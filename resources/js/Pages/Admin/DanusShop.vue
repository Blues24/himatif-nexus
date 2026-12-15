<script setup>
import { computed, onMounted, ref } from "vue";
import { Head, router, useForm, usePoll } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { resolveStorageUrl } from "@/utils/storageUrl";
import { normalizeWhatsappNumber } from "@/utils/whatsapp";
import { confirmAdminAction } from "@/Components/Admin/confirmAdminAction";

const props = defineProps({
    products: { type: Object, default: () => ({ data: [] }) },
    orders: { type: Object, default: () => ({ data: [] }) },
    pendingOrdersCount: { type: Number, default: 0 },
    editProduct: { type: Object, default: null },
});

usePoll(5000, { only: ["orders", "pendingOrdersCount"] });

const activeTab = ref("produk");
const searchQuery = ref("");
const statusFilter = ref("Semua status");
const isEditing = ref(false);
const showProductForm = ref(false);
const imagePreview = ref(null);
const form = useForm({
    id: null,
    name: "",
    price: "",
    stock: "",
    desc: "",
    imageName: "",
    gambar_produk: null,
});

const products = computed(() => (props.products.data || []).map((product) => {
    const initials = product.nama_produk.trim().split(/\s+/).slice(0, 2).map((part) => part[0]).join("");

    return {
        id: product.produk_id,
        code: initials.toUpperCase(),
        name: product.nama_produk,
        desc: product.deskripsi_produk || "Belum ada deskripsi",
        price: Number(product.harga_produk),
        stock: Number(product.stok_produk),
        image: resolveStorageUrl(product.gambar_produk),
    };
}));

const brokenImages = ref({});
const markImageBroken = (id) => {
    brokenImages.value = { ...brokenImages.value, [id]: true };
};

const incomingOrders = computed(() => (props.orders.data || []).map((order) => {
    const normalizedWa = normalizeWhatsappNumber(order.no_whatsapp);

    return {
        id: order.transaksi_id,
        buyer: order.nama_pemesan || order.user?.nama || "Pengguna",
        nim: order.nim_kelas || order.user?.email || "—",
        whatsapp: order.no_whatsapp || "—",
        whatsappUrl: normalizedWa ? `https://wa.me/${normalizedWa}` : null,
        notes: order.catatan || "",
        item: (order.produk || []).map((product) => `${product.nama_produk} × ${product.pivot?.quantity || 1}`).join(", ") || "Detail produk tidak tersedia",
        total: order.total_bayar,
        status: order.status_transaksi === "menunggu" ? "Menunggu verifikasi" : "Sudah diambil",
    };
}));

const getProductStatus = (stock) => {
    if (stock <= 0) return { label: "Habis", class: "status-danger" };
    if (stock <= 10) return { label: "Stok menipis", class: "status-warning" };
    return { label: "Tersedia", class: "status-success" };
};

const formatRupiah = (amount) => `Rp${Number(amount || 0).toLocaleString("id-ID")}`;

const filteredProducts = computed(() => products.value.filter((product) => {
    const query = searchQuery.value.toLowerCase();
    const matchesSearch = `${product.name} ${product.desc}`.toLowerCase().includes(query);
    const matchesStatus = statusFilter.value === "Semua status"
        || getProductStatus(product.stock).label === statusFilter.value;

    return matchesSearch && matchesStatus;
}));

const resetForm = () => {
    isEditing.value = false;
    showProductForm.value = false;
    imagePreview.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const openNewProduct = () => {
    resetForm();
    showProductForm.value = true;
    activeTab.value = "produk";
};

const editProduct = (product) => {
    isEditing.value = true;
    showProductForm.value = true;
    form.clearErrors();
    form.id = product.id;
    form.name = product.name;
    form.price = product.price;
    form.stock = product.stock;
    form.desc = product.desc === "Belum ada deskripsi" ? "" : product.desc;
    form.imageName = "";
    form.gambar_produk = null;
    imagePreview.value = product.image || null;
};

onMounted(() => {
    if (!props.editProduct) {
        return;
    }

    editProduct({
        id: props.editProduct.produk_id,
        name: props.editProduct.nama_produk,
        desc: props.editProduct.deskripsi_produk || "",
        price: Number(props.editProduct.harga_produk),
        stock: Number(props.editProduct.stok_produk),
        image: resolveStorageUrl(props.editProduct.gambar_produk),
    });
});

const saveProduct = () => {
    if (!form.name.trim()) return;

    const url = isEditing.value ? `/produk/${form.id}` : "/produk";
    const options = { preserveScroll: true, onSuccess: resetForm };

    form.transform((data) => ({
        nama_produk: data.name,
        deskripsi_produk: data.desc,
        harga_produk: data.price,
        stok_produk: data.stock,
        ...(data.gambar_produk ? { gambar_produk: data.gambar_produk } : {}),
        ...(isEditing.value ? { _method: "patch" } : {}),
    })).post(url, options);
};

const deleteProduct = async (id) => {
    if (await confirmAdminAction({ title: 'Hapus produk?', message: 'Produk ini akan dihapus dari katalog.' })) {
        router.delete(`/produk/${id}`, { preserveScroll: true });
    }
};

const handleFileChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.gambar_produk = file || null;
    form.imageName = file?.name || "";
    imagePreview.value = file ? URL.createObjectURL(file) : null;
};

const verifyOrder = async (order) => {
    if (order.status === "Menunggu verifikasi" && await confirmAdminAction({ title: 'Konfirmasi pesanan?', message: `Pesanan ${order.id} akan ditandai untuk diproses.`, confirmLabel: 'Konfirmasi', tone: 'primary' })) {
        router.post(`/transaksi/${order.id}/confirm`, {}, { preserveScroll: true });
    }
};
</script>

<template>
  <Head title="Shop - Panel Admin HIMATIF" />

  <AdminLayout
    title="Shop"
    subtitle="Kelola produk merchandise resmi HIMATIF dan verifikasi pesanan."
  >
    <template #actions>
      <button class="admin-button primary" type="button" :aria-expanded="showProductForm" @click="showProductForm ? resetForm() : openNewProduct()">
        {{ showProductForm ? 'Tutup formulir' : 'Tambah produk' }}
      </button>
    </template>

    <!-- Segmented Tabs -->
    <div class="tab-switcher mb-3">
      <button
        type="button"
        class="tab-btn"
        :class="{ active: activeTab === 'produk' }"
        @click="activeTab = 'produk'"
      >
        Produk
      </button>
      <button
        type="button"
        class="tab-btn"
        :class="{ active: activeTab === 'pesanan' }"
        @click="activeTab = 'pesanan'"
      >
        Pesanan masuk · {{ incomingOrders.length }}
      </button>
    </div>

        <!-- TAB 1: KELOLA PRODUK -->
    <div v-if="activeTab === 'produk'" class="admin-grid shop-products-grid" :class="{ 'form-closed': !showProductForm }">
            <!-- Kolom Kiri: Filter & Tabel Produk -->
            <section class="admin-panel">
                <div class="admin-panel-heading"><div><h2>Daftar produk</h2><p>{{ products.length }} produk dalam katalog</p></div></div>
                <div class="admin-toolbar">
                    <label class="admin-search"><span class="visually-hidden">Cari produk</span>
                            <input
                                v-model="searchQuery"
                                type="text"
                                class="custom-input"
                                placeholder="Cari nama produk"
                            />
                    </label>
                            <select
                                v-model="statusFilter"
                                class="admin-select"
                                aria-label="Filter status produk"
                            >
                                <option value="Semua status">
                                    Semua status
                                </option>
                                <option value="Tersedia">Tersedia</option>
                                <option value="Stok menipis">
                                    Stok menipis
                                </option>
                                <option value="Habis">Habis</option>
                            </select>
                        <div class="admin-muted">
                            {{ filteredProducts.length }} produk
                        </div>
                </div>

                <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>PRODUK</th>
                                    <th>HARGA</th>
                                    <th>STOK</th>
                                    <th>STATUS</th>
                                    <th class="text-end">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in filteredProducts"
                                    :key="item.id"
                                >
                                    <td>
                                        <div
                                            class="d-flex align-items-center gap-3"
                                        >
                                            <div class="prod-avatar overflow-hidden">
                                                <img
                                                    v-if="item.image && !brokenImages[item.id]"
                                                    :src="item.image"
                                                    :alt="item.name"
                                                    class="w-100 h-100 object-fit-cover"
                                                    @error="markImageBroken(item.id)"
                                                />
                                                <span v-else>{{ item.code }}</span>
                                            </div>
                                            <div>
                                                <div
                                                    class="fw-semibold text-dark"
                                                    style="font-size: 13.5px"
                                                >
                                                    {{ item.name }}
                                                </div>
                                                <div
                                                    class="text-secondary"
                                                    style="font-size: 12px"
                                                >
                                                    {{ item.desc }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-dark">
                                        {{ formatRupiah(item.price) }}
                                    </td>
                                    <td class="text-dark">{{ item.stock }}</td>
                                    <td>
                                        <span
                                            class="admin-status"
                                            :class="getProductStatus(item.stock).class"
                                        >
                                            {{
                                                getProductStatus(item.stock)
                                                    .label
                                            }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button
                                                type="button"
                                                class="action-icon-btn"
                                                title="Edit produk"
                                                @click="editProduct(item)"
                                            >
                                                <svg
                                                    width="14"
                                                    height="14"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <path d="M12 20h9"></path>
                                                    <path
                                                        d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"
                                                    ></path>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                class="action-icon-btn delete"
                                                title="Hapus produk"
                                                @click="deleteProduct(item.id)"
                                            >
                                                <svg
                                                    width="14"
                                                    height="14"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <polyline
                                                        points="3 6 5 6 21 6"
                                                    ></polyline>
                                                    <path
                                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                                                    ></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="filteredProducts.length === 0">
                                    <td
                                        colspan="5"
                                        class="text-center text-secondary py-4"
                                    >
                                        Produk tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                </div>
            </section>

            <!-- Kolom Kanan: Form Tambah / Edit Produk -->
            <AdminFormTransition>
            <aside v-if="showProductForm" class="admin-panel admin-form-panel">
                    <div class="admin-panel-heading"><div><h2>{{ isEditing ? 'Edit produk' : 'Tambah produk' }}</h2><p>Lengkapi detail produk dan pratinjau fotonya sebelum disimpan.</p></div><button type="button" class="admin-text-button" aria-label="Tutup formulir produk" @click="resetForm">Tutup</button></div>

                    <form class="admin-form" @submit.prevent="saveProduct">
                        <label>Nama produk
                            <input
                                v-model="form.name"
                                type="text"
                                class="custom-input"
                                placeholder="Contoh: Kaos HIMATIF"
                                required
                            />
                        </label>
                        <div v-if="form.errors.nama_produk" class="text-danger mt-1" style="font-size: 11.5px">
                            {{ form.errors.nama_produk }}
                        </div>

                        <div class="form-two-columns">
                            <div>
                                <label>Harga (Rp)
                                <input
                                    v-model="form.price"
                                    type="number"
                                    min="0"
                                    class="custom-input"
                                    required
                                />
                                </label>
                                <div v-if="form.errors.harga_produk" class="text-danger mt-1" style="font-size: 11.5px">
                                    {{ form.errors.harga_produk }}
                                </div>
                            </div>
                            <div>
                                <label class="form-label custom-label"
                                    >Stok</label
                                >
                                <input
                                    v-model="form.stock"
                                    type="number"
                                    min="0"
                                    class="custom-input"
                                    required
                                />
                                <div v-if="form.errors.stok_produk" class="text-danger mt-1" style="font-size: 11.5px">
                                    {{ form.errors.stok_produk }}
                                </div>
                            </div>
                        </div>

                        <label>Deskripsi
                            <textarea
                                v-model="form.desc"
                                rows="3"
                                class="custom-input"
                                placeholder="Bahan, ukuran, dan keterangan lain"
                            ></textarea>
                        </label>
                        <div v-if="form.errors.deskripsi_produk" class="text-danger mt-1" style="font-size: 11.5px">
                            {{ form.errors.deskripsi_produk }}
                        </div>

                        <img v-if="imagePreview" :src="imagePreview" alt="Pratinjau gambar produk" class="admin-upload-preview mb-3" />

                        <div class="mb-3">
                          <label class="form-label custom-label">Gambar produk</label>
                          <label class="upload-dropzone d-flex flex-column align-items-center justify-content-center text-center">
                            <input type="file" class="d-none" accept=".jpg,.jpeg,.png" @change="handleFileChange" />
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="2" class="mb-1">
                              <path d="M12 19V5M5 12l7-7 7 7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <div style="font-size: 12.5px;">
                              <span class="fw-semibold" style="color: #00A3FF;">Pilih file</span>
                              <span class="text-secondary"> atau seret ke sini</span>
                            </div>
                            <div class="text-secondary" style="font-size: 11px;">
                              {{ form.imageName || 'JPG atau PNG, maks. 2 MB' }}
                            </div>
                          </label>
                          <div v-if="form.errors.gambar_produk" class="text-danger mt-1" style="font-size: 11.5px">
                            {{ form.errors.gambar_produk }}
                          </div>
                        </div>

                        <div class="admin-form-actions">
                          <button type="submit" class="admin-button primary" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : isEditing ? 'Simpan perubahan' : 'Simpan produk' }}</button>
                          <button v-if="isEditing" type="button" class="admin-button secondary" @click="resetForm">Batal</button>
                        </div>
                    </form>
            </aside>
            </AdminFormTransition>
        </div>

        <!-- TAB 2: PESANAN MASUK -->
        <section v-else class="admin-panel">
            <div class="admin-panel-heading"><div><h2>Daftar pesanan masuk</h2><p>Pesanan menunggu verifikasi akan ditandai untuk ditindaklanjuti.</p></div><span class="admin-muted">{{ incomingOrders.length }} pesanan ditampilkan</span></div>

            <div v-if="incomingOrders.length" class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>NO. PESANAN</th>
                            <th>PEMESAN</th>
                            <th>PRODUK</th>
                            <th>TOTAL</th>
                            <th>STATUS</th>
                            <th class="text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="order in incomingOrders" :key="order.id">
                            <td
                                class="font-monospace text-secondary"
                                style="font-size: 12px"
                            >
                                {{ order.id }}
                            </td>
                            <td>
                                <div class="fw-semibold">{{ order.buyer }}</div>
                                <div
                                    class="text-secondary"
                                    style="font-size: 11.5px"
                                >
                                    {{ order.nim }} ·
                                    <a
                                        v-if="order.whatsappUrl"
                                        :href="order.whatsappUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-success text-decoration-none fw-semibold"
                                    >
                                        WA: {{ order.whatsapp }}
                                    </a>
                                    <span v-else>WA: {{ order.whatsapp }}</span>
                                </div>
                            </td>
                            <td>
                                <div>{{ order.item }}</div>
                                <div v-if="order.notes" class="text-secondary" style="font-size: 11.5px">
                                    Catatan: {{ order.notes }}
                                </div>
                            </td>
                            <td class="fw-medium">
                                {{ formatRupiah(order.total) }}
                            </td>
                            <td>
                                <span
                                    class="admin-status"
                                    :class="{
                                        'status-warning':
                                            order.status ===
                                            'Menunggu verifikasi',
                                        'status-success':
                                            order.status === 'Sudah diambil',
                                        'status-neutral':
                                            order.status !== 'Menunggu verifikasi' && order.status !== 'Sudah diambil',
                                    }"
                                >
                                    {{ order.status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button
                                    v-if="order.status === 'Menunggu verifikasi'"
                                    class="admin-button primary small"
                                    @click="verifyOrder(order)"
                                >
                                    {{
                                        "Konfirmasi"
                                    }}
                                </button>
                                <span
                                    v-else
                                    class="text-secondary"
                                    style="font-size: 12px"
                                    >Selesai</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="admin-empty compact"><strong>Belum ada pesanan masuk.</strong><span>Pesanan baru akan muncul otomatis di sini.</span></div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.prod-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background-color: #e6f4f1;
    color: #07546d;
    font-size: 11.5px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.action-icon-btn {
    width: 40px;
    height: 40px;
    border-radius: 7px;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    color: #4b5563;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}

.action-icon-btn:hover {
    background-color: #f9fafb;
    color: #111827;
}

.action-icon-btn.delete {
    color: #dc2626;
}
.action-icon-btn.delete:hover {
    background-color: #fef2f2;
    border-color: #fecaca;
}

</style>
