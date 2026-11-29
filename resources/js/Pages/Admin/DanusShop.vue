<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';

const props = defineProps({
    products: { type: Object, default: () => ({ data: [], links: [] }) },
    orders: { type: Object, default: () => ({ data: [], links: [] }) },
});

const activeTab = ref('produk');
const search = ref('');
const statusFilter = ref('semua');
const editingProductId = ref(null);
const form = useForm({
    nama_produk: '',
    deskripsi_produk: '',
    harga_produk: '',
    stok_produk: '',
    gambar_produk: null,
});

const productRows = computed(() => {
    const rows = props.products.data || [];
    return rows.filter((product) => {
        const matchesSearch = `${product.nama_produk} ${product.deskripsi_produk || ''}`
            .toLowerCase()
            .includes(search.value.toLowerCase());
        const matchesStatus = statusFilter.value === 'semua'
            || (statusFilter.value === 'habis' && Number(product.stok_produk) === 0)
            || (statusFilter.value === 'menipis' && Number(product.stok_produk) > 0 && Number(product.stok_produk) <= 5)
            || (statusFilter.value === 'tersedia' && Number(product.stok_produk) > 5);

        return matchesSearch && matchesStatus;
    });
});

const orderRows = computed(() => {
    const rows = props.orders.data || [];
    return rows.filter((order) => `${order.user?.nama || ''} ${order.transaksi_id}`
        .toLowerCase()
        .includes(search.value.toLowerCase()));
});

const formatRupiah = (amount) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(amount || 0));

const resetForm = () => {
    editingProductId.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const editProduct = (product) => {
    editingProductId.value = product.produk_id;
    form.clearErrors();
    form.nama_produk = product.nama_produk;
    form.deskripsi_produk = product.deskripsi_produk || '';
    form.harga_produk = product.harga_produk;
    form.stok_produk = product.stok_produk;
    form.gambar_produk = null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const saveProduct = () => {
    if (editingProductId.value) {
        form.transform((data) => ({ ...data, _method: 'patch' }))
            .post(`/produk/${editingProductId.value}`, {
                preserveScroll: true,
                onSuccess: resetForm,
            });
        return;
    }

    form.post('/produk', {
        preserveScroll: true,
        onSuccess: resetForm,
    });
};

const deleteProduct = (product) => {
    if (window.confirm(`Hapus produk “${product.nama_produk}”?`)) {
        router.delete(`/produk/${product.produk_id}`, { preserveScroll: true });
    }
};

const confirmOrder = (order) => {
    if (window.confirm(`Konfirmasi pesanan dari ${order.user?.nama || 'pengguna'}?`)) {
        router.post(`/transaksi/${order.transaksi_id}/confirm`, {}, { preserveScroll: true });
    }
};

const stockStatus = (stock) => {
    if (Number(stock) <= 0) return { label: 'Habis', class: 'status-danger' };
    if (Number(stock) <= 5) return { label: 'Menipis', class: 'status-warning' };
    return { label: 'Tersedia', class: 'status-success' };
};
</script>

<template>
    <Head title="Penjualan Danus" />

    <AdminLayout title="Penjualan" subtitle="Kelola katalog produk dan pesanan yang masuk.">
        <template #actions>
            <button class="admin-button primary" type="button" @click="activeTab = 'produk'; resetForm()">
                Tambah produk
            </button>
        </template>

        <div class="admin-tabs" role="tablist" aria-label="Menu penjualan">
            <button type="button" role="tab" :aria-selected="activeTab === 'produk'" :class="{ active: activeTab === 'produk' }" @click="activeTab = 'produk'">
                Produk <span class="tab-count">{{ products.total ?? productRows.length }}</span>
            </button>
            <button type="button" role="tab" :aria-selected="activeTab === 'pesanan'" :class="{ active: activeTab === 'pesanan' }" @click="activeTab = 'pesanan'">
                Pesanan <span class="tab-count">{{ orders.total ?? orderRows.length }}</span>
            </button>
        </div>

        <section v-if="activeTab === 'produk'" class="admin-grid">
            <div class="admin-panel">
                <div class="admin-panel-heading">
                    <div>
                        <h2>Katalog produk</h2>
                        <p>Stok yang diperbarui di sini langsung dipakai di halaman produk.</p>
                    </div>
                </div>

                <div class="admin-toolbar">
                    <label class="admin-search">
                        <span class="visually-hidden">Cari produk</span>
                        <input v-model="search" type="search" placeholder="Cari nama produk" />
                    </label>
                    <select v-model="statusFilter" class="admin-select" aria-label="Filter stok">
                        <option value="semua">Semua stok</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="menipis">Menipis</option>
                        <option value="habis">Habis</option>
                    </select>
                </div>

                <div v-if="productRows.length" class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Produk</th><th>Harga</th><th>Stok</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            <tr v-for="product in productRows" :key="product.produk_id">
                                <td><strong>{{ product.nama_produk }}</strong><small>{{ product.deskripsi_produk || 'Belum ada deskripsi' }}</small></td>
                                <td>{{ formatRupiah(product.harga_produk) }}</td>
                                <td>{{ product.stok_produk }}</td>
                                <td><span class="admin-status" :class="stockStatus(product.stok_produk).class">{{ stockStatus(product.stok_produk).label }}</span></td>
                                <td class="admin-row-actions">
                                    <button class="admin-text-button" type="button" @click="editProduct(product)">Edit</button>
                                    <button class="admin-text-button danger" type="button" @click="deleteProduct(product)">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Belum ada produk yang cocok.</strong><span>Ubah pencarian atau tambahkan produk baru.</span></div>
                <Pagination :links="products.links || []" />
            </div>

            <aside class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingProductId ? 'Edit produk' : 'Produk baru' }}</h2><p>Informasi ini tampil di katalog pengguna.</p></div></div>
                <form class="admin-form" @submit.prevent="saveProduct">
                    <label>Nama produk<input v-model="form.nama_produk" required maxlength="255" /><small v-if="form.errors.nama_produk" class="field-error">{{ form.errors.nama_produk }}</small></label>
                    <label>Deskripsi<textarea v-model="form.deskripsi_produk" rows="3" /></label>
                    <div class="form-two-columns">
                        <label>Harga (Rp)<input v-model="form.harga_produk" type="number" min="0" step="1" required /><small v-if="form.errors.harga_produk" class="field-error">{{ form.errors.harga_produk }}</small></label>
                        <label>Stok<input v-model="form.stok_produk" type="number" min="0" step="1" required /><small v-if="form.errors.stok_produk" class="field-error">{{ form.errors.stok_produk }}</small></label>
                    </div>
                    <label>Foto produk<input type="file" accept="image/*" @input="form.gambar_produk = $event.target.files[0] || null" /><small v-if="form.errors.gambar_produk" class="field-error">{{ form.errors.gambar_produk }}</small></label>
                    <div class="admin-form-actions">
                        <button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingProductId ? 'Simpan perubahan' : 'Simpan produk' }}</button>
                        <button v-if="editingProductId" class="admin-button secondary" type="button" @click="resetForm">Batal</button>
                    </div>
                </form>
            </aside>
        </section>

        <section v-else class="admin-panel">
            <div class="admin-panel-heading">
                <div><h2>Pesanan masuk</h2><p>Konfirmasi transaksi yang masih menunggu.</p></div>
                <label class="admin-search"><span class="visually-hidden">Cari pesanan</span><input v-model="search" type="search" placeholder="Cari nama atau nomor pesanan" /></label>
            </div>
            <div v-if="orderRows.length" class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>No. pesanan</th><th>Pemesan</th><th>Total</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                    <tbody>
                        <tr v-for="order in orderRows" :key="order.transaksi_id">
                            <td><strong>TRX-{{ order.transaksi_id }}</strong><small>{{ order.created_at ? new Date(order.created_at).toLocaleDateString('id-ID') : 'Tanggal tidak tersedia' }}</small></td>
                            <td><strong>{{ order.user?.nama || 'Pengguna' }}</strong><small>{{ (order.produk || []).map((product) => `${product.nama_produk} × ${product.pivot?.quantity || 1}`).join(', ') || 'Detail produk tidak tersedia' }}</small></td>
                            <td>{{ formatRupiah(order.total_bayar) }}</td>
                            <td><span class="admin-status" :class="order.status_transaksi === 'menunggu' ? 'status-warning' : 'status-success'">{{ order.status_transaksi === 'menunggu' ? 'Menunggu konfirmasi' : order.status_transaksi }}</span></td>
                            <td><button v-if="order.status_transaksi === 'menunggu'" class="admin-button small primary" type="button" @click="confirmOrder(order)">Konfirmasi</button><span v-else class="admin-muted">Selesai</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="admin-empty"><strong>Belum ada pesanan.</strong><span>Pesanan baru akan muncul di sini.</span></div>
            <Pagination :links="orders.links || []" />
        </section>
    </AdminLayout>
</template>
