<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminFormTransition from '@/Components/Admin/AdminFormTransition.vue';
import { useAdminFormDrawer } from '@/Components/Admin/useAdminFormDrawer';
import Pagination from '@/Components/Admin/Pagination.vue';
import { resolveStorageUrl } from '@/utils/storageUrl';
import { normalizeWhatsappNumber } from '@/utils/whatsapp';
import { confirmAdminAction } from '@/Components/Admin/confirmAdminAction';

const props = defineProps({
    inventoryItems: { type: Object, default: () => ({ data: [], links: [] }) },
    rentals: { type: Object, default: () => ({ data: [], links: [] }) },
    editItem: { type: Object, default: null },
});

const page = usePage();
const activeTab = ref('inventaris');
const search = ref('');
const conditionFilter = ref('semua');
const editingId = ref(null);
const showItemForm = ref(false);
const { isGridClosed, onDrawerAfterLeave } = useAdminFormDrawer(showItemForm);
const imagePreview = ref(null);
const form = useForm({ nama_barang: '', stok: 0, kondisi: 'baik', gambar_barang: null });

const inventoryRows = computed(() => (props.inventoryItems.data || []).filter((item) => {
    const matchesSearch = item.nama_barang.toLowerCase().includes(search.value.toLowerCase());
    return matchesSearch && (conditionFilter.value === 'semua' || item.kondisi === conditionFilter.value);
}));

const rentalRows = computed(() => props.rentals.data || []);

const resetForm = () => {
    editingId.value = null;
    showItemForm.value = false;
    imagePreview.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const openNewItemForm = () => {
    resetForm();
    activeTab.value = 'inventaris';
    showItemForm.value = true;
};

const editItem = (item) => {
    activeTab.value = 'inventaris';
    editingId.value = item.inventaris_id;
    showItemForm.value = true;
    form.clearErrors();
    form.nama_barang = item.nama_barang;
    form.stok = item.stok;
    form.kondisi = item.kondisi;
    form.gambar_barang = null;
    imagePreview.value = item.gambar_barang ? `/storage/${item.gambar_barang}` : null;
    document.querySelector('.admin-main')?.scrollTo({ top: 0, behavior: 'smooth' });
};

onMounted(() => {
    if (props.editItem) {
        editItem(props.editItem);
    }
});

const handleImageChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.gambar_barang = file;
    imagePreview.value = file ? URL.createObjectURL(file) : null;
};

const saveItem = () => {
    const options = { preserveScroll: true, onSuccess: resetForm };
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(`/inventaris/${editingId.value}`, options);
        return;
    }
    form.post('/inventaris', options);
};

const deleteItem = async (item) => {
    if (await confirmAdminAction({ title: 'Hapus inventaris?', message: `“${item.nama_barang}” akan dihapus dari inventaris.` })) {
        router.delete(`/inventaris/${item.inventaris_id}`, { preserveScroll: true });
    }
};

const handleRental = async (rental, action) => {
    const actionLabels = { approve: 'setujui', reject: 'tolak', return: 'tandai sudah dikembalikan' };
    if (await confirmAdminAction({ title: 'Konfirmasi permohonan', message: `Yakin ingin ${actionLabels[action]} permintaan ini?`, confirmLabel: 'Lanjutkan', tone: 'primary' })) {
        router.post(`/penyewaan/${rental.id}/${action}`, {}, { preserveScroll: true });
    }
};

const conditionLabel = (condition) => ({ baik: 'Baik', rusak: 'Rusak', hilang: 'Hilang' }[condition] || condition);
const rentalStatus = (status) => ({
    pending: { label: 'Menunggu', class: 'status-warning' },
    disetujui: { label: 'Disetujui', class: 'status-success' },
    ditolak: { label: 'Ditolak', class: 'status-danger' },
    dikembalikan: { label: 'Dikembalikan', class: 'status-neutral' },
}[status] || { label: status, class: 'status-neutral' });

const formatDate = (date) => date
    ? new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
    : 'Belum ditentukan';

const rentalWhatsappUrl = (phone) => {
    const normalized = normalizeWhatsappNumber(phone);
    return normalized ? `https://wa.me/${normalized}` : null;
};
</script>

<template>
    <Head title="Penyewaan dan Inventaris" />

    <AdminLayout title="Penyewaan & Inventaris" subtitle="Kelola stok alat serta permohonan peminjaman dari pengguna.">
        <template #actions>
            <button v-if="activeTab === 'inventaris'" class="admin-button primary" type="button" :aria-expanded="showItemForm" @click="showItemForm ? resetForm() : openNewItemForm()">{{ showItemForm ? 'Tutup formulir' : 'Tambah alat' }}</button>
        </template>

        <div class="admin-tabs" role="tablist" aria-label="Menu Manset">
            <button type="button" role="tab" :aria-selected="activeTab === 'inventaris'" :class="{ active: activeTab === 'inventaris' }" @click="activeTab = 'inventaris'">
                Inventaris <span class="tab-count">{{ inventoryItems.total ?? inventoryRows.length }}</span>
            </button>
            <button type="button" role="tab" :aria-selected="activeTab === 'penyewaan'" :class="{ active: activeTab === 'penyewaan' }" @click="activeTab = 'penyewaan'">
                Permohonan <span class="tab-count">{{ rentals.total ?? rentalRows.length }}</span>
            </button>
        </div>

        <div v-if="activeTab === 'inventaris'" class="admin-grid" :class="{ 'form-closed': isGridClosed }">
            <section class="admin-panel">
                <div class="admin-panel-heading"><div><h2>Daftar inventaris</h2><p>Jumlah stok dan kondisi yang tampil untuk pengguna.</p></div></div>
                <div class="admin-toolbar">
                    <label class="admin-search"><span class="visually-hidden">Cari alat</span><input v-model="search" type="search" placeholder="Cari nama alat" /></label>
                    <select v-model="conditionFilter" class="admin-select" aria-label="Filter kondisi alat">
                        <option value="semua">Semua kondisi</option><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="hilang">Hilang</option>
                    </select>
                </div>
                <div v-if="inventoryRows.length" class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Nama alat</th><th>Stok</th><th>Kondisi</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            <tr v-for="item in inventoryRows" :key="item.inventaris_id">
                                <td><div class="admin-item-with-image"><img v-if="resolveStorageUrl(item.gambar_barang)" :src="resolveStorageUrl(item.gambar_barang)" :alt="`Foto ${item.nama_barang}`" /><strong>{{ item.nama_barang }}</strong></div></td><td>{{ item.stok }} unit</td>
                                <td><span class="admin-status" :class="item.kondisi === 'baik' ? 'status-success' : 'status-warning'">{{ conditionLabel(item.kondisi) }}</span></td>
                                <td class="admin-row-actions"><button class="admin-text-button" type="button" @click="editItem(item)">Edit</button><button class="admin-text-button danger" type="button" @click="deleteItem(item)">Hapus</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Inventaris masih kosong.</strong><span>Tambahkan alat agar pengguna dapat melihat ketersediaannya.</span></div>
                <Pagination :links="inventoryItems.links || []" />
            </section>

            <AdminFormTransition @after-leave="onDrawerAfterLeave">
            <aside v-if="showItemForm" class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingId ? 'Edit alat' : 'Tambah alat' }}</h2><p>Kolom mengikuti data inventaris yang digunakan aplikasi.</p></div><button type="button" class="admin-text-button" aria-label="Tutup formulir inventaris" @click="resetForm">Tutup</button></div>
                <form class="admin-form" @submit.prevent="saveItem">
                    <label>Nama alat<input v-model="form.nama_barang" required maxlength="255" /><small v-if="form.errors.nama_barang" class="field-error">{{ form.errors.nama_barang }}</small></label>
                    <label>Jumlah stok<input v-model="form.stok" type="number" min="0" step="1" required /><small v-if="form.errors.stok" class="field-error">{{ form.errors.stok }}</small></label>
                    <label>Kondisi<select v-model="form.kondisi" required><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="hilang">Hilang</option></select><small v-if="form.errors.kondisi" class="field-error">{{ form.errors.kondisi }}</small></label>
                    <label>Foto alat<input type="file" accept="image/jpeg,image/png,image/webp" @change="handleImageChange" /><small v-if="form.errors.gambar_barang" class="field-error">{{ form.errors.gambar_barang }}</small><small>JPG, PNG, atau WebP; maksimal 2 MB.</small></label>
                    <img v-if="imagePreview" :src="imagePreview" alt="Pratinjau foto alat" class="admin-upload-preview" />
                    <div class="admin-form-actions"><button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Simpan alat' }}</button><button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button></div>
                </form>
            </aside>
            </AdminFormTransition>
        </div>

        <section v-else class="admin-panel">
            <div class="admin-panel-heading"><div><h2>Permohonan peminjaman</h2><p>Setujui permohonan yang memenuhi syarat, lalu catat pengembaliannya.</p></div><label class="admin-search"><span class="visually-hidden">Cari permohonan</span><input v-model="search" type="search" placeholder="Cari peminjam atau alat" /></label></div>
            <div v-if="rentalRows.length" class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Peminjam</th><th>Alat</th><th>Jadwal</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                    <tbody>
                        <tr v-for="rental in rentalRows.filter((item) => `${item.nama_peminjam || item.user?.nama || ''} ${item.nim_organisasi || ''} ${item.inventaris_alat?.nama_barang || ''}`.toLowerCase().includes(search.toLowerCase()))" :key="rental.id">
                            <td>
                                <strong>{{ rental.nama_peminjam || rental.user?.nama || 'Pengguna' }}</strong>
                                <small v-if="rental.nim_organisasi">{{ rental.nim_organisasi }}</small>
                                <small>
                                    {{ rental.jumlah_pinjam }} unit
                                    <template v-if="rental.no_whatsapp">
                                        ·
                                        <a
                                            v-if="rentalWhatsappUrl(rental.no_whatsapp)"
                                            :href="rentalWhatsappUrl(rental.no_whatsapp)"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="admin-inline-link"
                                        >
                                            WA: {{ rental.no_whatsapp }}
                                        </a>
                                    </template>
                                </small>
                            </td>
                            <td>
                                {{ rental.inventaris_alat?.nama_barang || 'Alat tidak ditemukan' }}
                                <small v-if="rental.keperluan">{{ rental.keperluan }}</small>
                            </td>
                            <td>{{ formatDate(rental.tanggal_pinjam) }}<small>Sampai {{ formatDate(rental.tanggal_kembali) }}</small></td>
                            <td><span class="admin-status" :class="rentalStatus(rental.status).class">{{ rentalStatus(rental.status).label }}</span></td>
                            <td class="admin-row-actions" v-if="rental.status === 'pending'"><button class="admin-text-button" type="button" @click="handleRental(rental, 'approve')">Setujui</button><button class="admin-text-button danger" type="button" @click="handleRental(rental, 'reject')">Tolak</button></td>
                            <td v-else-if="rental.status === 'disetujui'"><button class="admin-button small secondary" type="button" @click="handleRental(rental, 'return')">Tandai kembali</button></td>
                            <td v-else class="admin-muted">—</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="admin-empty"><strong>Belum ada permohonan.</strong><span>Permohonan pengguna akan muncul di sini.</span></div>
            <Pagination :links="rentals.links || []" />
        </section>
    </AdminLayout>
</template>
