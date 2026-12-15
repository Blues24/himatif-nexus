<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { animateFadeStagger, animateNumericValue, prefersReducedMotion } from '@/Components/Admin/adminMotion';
import { useAdminRole } from '@/Components/Admin/useAdminRole';
import { confirmAdminAction } from '@/Components/Admin/confirmAdminAction';

const props = defineProps({
    role: { type: String, default: 'bph' },
    stats: { type: Object, default: () => ({}) },
    recentOrders: { type: Array, default: () => [] },
    lowStockProducts: { type: Array, default: () => [] },
    pendingRentals: { type: Array, default: () => [] },
    inventoryItems: { type: Array, default: () => [] },
    upcomingEvents: { type: Array, default: () => [] },
    recentArticles: { type: Array, default: () => [] },
});

const { userRole } = useAdminRole();

const roleDetails = {
    bph: { title: 'Selamat Datang di Dashboard Admin', subtitle: 'Pantau kegiatan dan tindak lanjut tiap divisi.' },
    infokom: { title: 'Ruang kerja Infokom', subtitle: 'Pantau publikasi informasi dan agenda kegiatan.' },
    danus: { title: 'Ruang kerja Danus', subtitle: 'Pantau pesanan, katalog, dan ketersediaan stok.' },
    manset: { title: 'Ruang kerja Manset', subtitle: 'Pantau kondisi inventaris dan permohonan peminjaman.' },
};

const heading = computed(() => roleDetails[userRole.value] || roleDetails.bph);
const cards = computed(() => {
    const stats = props.stats || {};
    const definitions = {
        bph: [
            ['Pesanan menunggu', 'pending_orders', 'Penjualan Danus'],
            ['Permohonan alat', 'pending_rentals', 'Penyewaan Manset'],
            ['Kegiatan mendatang', 'upcoming_events', 'Dikelola Infokom'],
            ['Artikel terbit', 'published_articles', `${stats.draft_articles ?? 0} draf`],
        ],
        infokom: [
            ['Kegiatan mendatang', 'upcoming_events', 'Agenda organisasi'],
            ['Artikel terbit', 'published_articles', 'Tampil di Formatif'],
            ['Artikel draf', 'draft_articles', 'Belum tampil ke pengguna'],
        ],
        danus: [
            ['Pesanan menunggu', 'pending_orders', 'Perlu dikonfirmasi'],
            ['Produk dalam katalog', 'total_products', 'Tampil ke pengguna'],
            ['Produk stok menipis', 'low_stock_products', 'Stok lima atau kurang'],
        ],
        manset: [
            ['Permohonan menunggu', 'pending_rentals', 'Perlu ditinjau'],
            ['Peminjaman aktif', 'active_rentals', 'Sudah disetujui'],
            ['Jumlah unit inventaris', 'inventory_units', 'Total stok tercatat'],
        ],
    };

    return (definitions[userRole.value] || definitions.bph).map(([label, key, hint]) => ({
        key,
        label,
        value: Number(stats[key] ?? 0),
        hint,
    }));
});

const statGridRef = ref(null);
const displayedStats = reactive({});
const activeCounterAnimations = new Map();
let activeEntranceAnimations = [];
let hasMounted = false;

const stopEntranceAnimations = () => {
    activeEntranceAnimations.forEach((anim) => anim?.cancel());
    activeEntranceAnimations = [];
};

const stopCounterAnimations = () => {
    activeCounterAnimations.forEach((anim) => anim?.cancel());
    activeCounterAnimations.clear();
};

const syncDisplayedStat = (key, targetValue, initialFrom = null) => {
    const target = Number(targetValue ?? 0);
    const prevAnim = activeCounterAnimations.get(key);
    if (prevAnim) {
        prevAnim.cancel();
        activeCounterAnimations.delete(key);
    }

    const from = initialFrom !== null ? initialFrom : Number(displayedStats[key] ?? target);

    if (prefersReducedMotion() || from === target) {
        displayedStats[key] = target;
        return;
    }

    displayedStats[key] = from;
    const anim = animateNumericValue({
        from,
        to: target,
        duration: 520,
        onUpdate: (value) => {
            displayedStats[key] = value;
        },
        onComplete: () => {
            activeCounterAnimations.delete(key);
        },
    });

    if (anim) {
        activeCounterAnimations.set(key, anim);
    }
};

const runDashboardEntrance = () => {
    stopEntranceAnimations();

    const statCards = statGridRef.value?.querySelectorAll('.admin-stat-card');
    const cardAnim = animateFadeStagger(statCards, {
        y: 10,
        duration: 240,
        staggerMs: 45,
    });
    if (cardAnim) {
        activeEntranceAnimations.push(cardAnim);
    }

    const sectionPanels = statGridRef.value?.parentElement?.querySelectorAll('.admin-module-link, .dashboard-section');
    const panelAnim = animateFadeStagger(sectionPanels, {
        y: 10,
        duration: 240,
        staggerMs: 35,
        startDelay: 70,
    });
    if (panelAnim) {
        activeEntranceAnimations.push(panelAnim);
    }
};

onMounted(() => {
    hasMounted = true;
    runDashboardEntrance();
    cards.value.forEach((card) => {
        syncDisplayedStat(card.key, card.value, 0);
    });
});

watch(
    [cards, userRole],
    async ([nextCards, nextRole], [, prevRole]) => {
        if (!hasMounted) {
            return;
        }

        const roleChanged = nextRole !== prevRole;
        if (roleChanged) {
            await nextTick();
            runDashboardEntrance();
        }

        nextCards.forEach((card) => {
            syncDisplayedStat(card.key, card.value, roleChanged ? 0 : null);
        });
    },
);

onBeforeUnmount(() => {
    stopEntranceAnimations();
    stopCounterAnimations();
});

const formatRupiah = (amount) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(amount || 0));

const formatDate = (date) => date
    ? new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
    : 'Tanggal belum diatur';

const approveRental = async (rental) => {
    if (await confirmAdminAction({ title: 'Setujui permohonan?', message: `Permohonan ${rental.nama_penyewa} akan disetujui.`, confirmLabel: 'Setujui', tone: 'primary' })) {
        router.post(`/penyewaan/${rental.id}/approve`, {}, { preserveScroll: true });
    }
};

const rejectRental = async (rental) => {
    if (await confirmAdminAction({ title: 'Tolak permohonan?', message: `Permohonan ${rental.nama_penyewa} akan ditolak.` })) {
        router.post(`/penyewaan/${rental.id}/reject`, {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Dashboard Admin" />

    <AdminLayout :title="heading.title" :subtitle="heading.subtitle">
        <template #actions>
            <Link v-if="userRole === 'infokom'" href="/admin/kegiatan" class="admin-button primary">Kelola kegiatan</Link>
            <Link v-else-if="userRole === 'danus'" href="/admin/penjualan" class="admin-button primary">Kelola penjualan</Link>
            <Link v-else-if="userRole === 'manset'" href="/admin/penyewaan" class="admin-button primary">Kelola penyewaan</Link>
            <Link v-else href="/admin/hak-akses" class="admin-button secondary">Kelola akun</Link>
        </template>

        <section ref="statGridRef" class="admin-stat-grid" :aria-label="`Ringkasan ${userRole}`">
            <article v-for="card in cards" :key="card.key" class="admin-stat-card">
                <span>{{ card.label }}</span><strong>{{ displayedStats[card.key] ?? card.value }}</strong><small>{{ card.hint }}</small>
            </article>
        </section>

        <section v-if="userRole === 'bph'" class="admin-panel">
            <div class="admin-panel-heading"><div><h2>Akses per divisi</h2><p>Pilih modul untuk melihat data dan tindak lanjutnya.</p></div></div>
            <div class="admin-module-grid">
                <Link href="/admin/kegiatan" class="admin-module-link"><strong>Infokom</strong><span>{{ stats.upcoming_events ?? 0 }} kegiatan mendatang · {{ stats.draft_articles ?? 0 }} artikel draf</span><b>Buka Kegiatan & Informasi</b></Link>
                <Link href="/admin/penjualan" class="admin-module-link"><strong>Danus</strong><span>{{ stats.pending_orders ?? 0 }} pesanan menunggu · {{ stats.low_stock_products ?? 0 }} produk stok menipis</span><b>Buka Penjualan</b></Link>
                <Link href="/admin/penyewaan" class="admin-module-link"><strong>Manset</strong><span>{{ stats.pending_rentals ?? 0 }} permohonan menunggu · {{ stats.active_rentals ?? 0 }} peminjaman aktif</span><b>Buka Penyewaan</b></Link>
            </div>
        </section>

        <section v-if="userRole === 'manset' || userRole === 'bph'" class="admin-panel dashboard-section">
            <div class="admin-panel-heading"><div><h2>Permohonan peminjaman</h2><p>Permohonan yang belum diproses.</p></div><Link href="/admin/penyewaan" class="admin-inline-link">Semua permohonan</Link></div>
            <div v-if="pendingRentals.length" class="admin-table-wrap">
                <table class="admin-table"><thead><tr><th>Peminjam</th><th>Alat</th><th>Tanggal</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                    <tbody><tr v-for="rental in pendingRentals" :key="rental.id"><td><strong>{{ rental.nama_penyewa }}</strong></td><td>{{ rental.nama_alat }}</td><td>{{ formatDate(rental.tanggal_mulai) }}<small>Sampai {{ formatDate(rental.tanggal_selesai) }}</small></td><td class="admin-row-actions"><button class="admin-text-button" type="button" @click="approveRental(rental)">Setujui</button><button class="admin-text-button danger" type="button" @click="rejectRental(rental)">Tolak</button></td></tr></tbody>
                </table>
            </div>
            <div v-else class="admin-empty compact"><strong>Tidak ada permohonan yang menunggu.</strong><span>Daftar akan diperbarui saat pengguna mengajukan peminjaman.</span></div>
        </section>

        <section v-if="userRole === 'danus' || userRole === 'bph'" class="admin-panel dashboard-section">
            <div class="admin-panel-heading"><div><h2>Pesanan terbaru</h2><p>Transaksi yang tercatat di sistem.</p></div><Link href="/admin/penjualan" class="admin-inline-link">Semua pesanan</Link></div>
            <div v-if="recentOrders.length" class="admin-table-wrap">
                <table class="admin-table"><thead><tr><th>No. transaksi</th><th>Pemesan</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody><tr v-for="order in recentOrders" :key="order.id"><td><strong>{{ order.no_pesanan }}</strong></td><td>{{ order.pemesan }}</td><td>{{ formatRupiah(order.total) }}</td><td><span class="admin-status" :class="order.status === 'Menunggu verifikasi' ? 'status-warning' : 'status-success'">{{ order.status }}</span></td></tr></tbody>
                </table>
            </div>
            <div v-else class="admin-empty compact"><strong>Belum ada transaksi.</strong><span>Transaksi akan muncul setelah pengguna membuat pesanan.</span></div>
        </section>

        <section v-if="userRole === 'danus'" class="admin-panel dashboard-section">
            <div class="admin-panel-heading"><div><h2>Stok perlu diperiksa</h2><p>Produk dengan stok lima atau kurang.</p></div><Link href="/admin/penjualan" class="admin-inline-link">Buka katalog</Link></div>
            <div v-if="lowStockProducts.length" class="admin-list">
                <div v-for="product in lowStockProducts" :key="product.id" class="admin-list-row"><strong>{{ product.name }}</strong><span>{{ product.stock }} tersisa</span></div>
            </div>
            <div v-else class="admin-empty compact"><strong>Belum ada produk dengan stok menipis.</strong></div>
        </section>

        <section v-if="userRole === 'infokom'" class="admin-panel dashboard-section">
            <div class="admin-panel-heading"><div><h2>Agenda mendatang</h2><p>Kegiatan berdasarkan tanggal pelaksanaan.</p></div><Link href="/admin/kegiatan" class="admin-inline-link">Buka kegiatan</Link></div>
            <div v-if="upcomingEvents.length" class="admin-list"><div v-for="event in upcomingEvents" :key="event.id" class="admin-list-row"><div><strong>{{ event.name }}</strong><small>{{ event.status }}</small></div><span>{{ formatDate(event.date) }}</span></div></div>
            <div v-else class="admin-empty compact"><strong>Belum ada kegiatan mendatang.</strong><span>Tambah agenda dari menu Kegiatan.</span></div>
            <div class="admin-panel-subheading"><h3>Artikel terbaru</h3><Link href="/admin/informasi" class="admin-inline-link">Buka informasi</Link></div>
            <div v-if="recentArticles.length" class="admin-list"><div v-for="article in recentArticles" :key="article.id" class="admin-list-row"><strong>{{ article.title }}</strong><span class="admin-status" :class="article.status === 'publish' ? 'status-success' : 'status-neutral'">{{ article.status === 'publish' ? 'Terbit' : 'Draf' }}</span></div></div>
            <div v-else class="admin-empty compact"><strong>Belum ada artikel.</strong><span>Tulis artikel pertama untuk Formatif.</span></div>
        </section>
    </AdminLayout>
</template>
