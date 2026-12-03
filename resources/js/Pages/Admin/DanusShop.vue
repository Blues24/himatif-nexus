<script setup>
import { computed, ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { resolveStorageUrl } from "@/utils/storageUrl";

const props = defineProps({
    products: { type: Object, default: () => ({ data: [] }) },
    orders: { type: Object, default: () => ({ data: [] }) },
});

const activeTab = ref("produk");
const searchQuery = ref("");
const statusFilter = ref("Semua status");
const isEditing = ref(false);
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
    const rawWa = String(order.no_whatsapp || "").replace(/\D/g, "");
    const normalizedWa = rawWa.startsWith("0") ? `62${rawWa.slice(1)}` : rawWa;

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
    if (stock <= 0) return { label: "Habis", type: "danger" };
    if (stock <= 10) return { label: "Stok menipis", type: "warning" };
    return { label: "Tersedia", type: "success" };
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
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const editProduct = (product) => {
    isEditing.value = true;
    form.clearErrors();
    form.id = product.id;
    form.name = product.name;
    form.price = product.price;
    form.stock = product.stock;
    form.desc = product.desc === "Belum ada deskripsi" ? "" : product.desc;
    form.imageName = "";
    form.gambar_produk = null;
};

const saveProduct = () => {
    if (!form.name.trim()) return;

    const url = isEditing.value ? `/produk/${form.id}` : "/produk";
    const options = { preserveScroll: true, onSuccess: resetForm };

    form.transform((data) => ({
        nama_produk: data.name,
        deskripsi_produk: data.desc,
        harga_produk: data.price,
        stok_produk: data.stock,
        gambar_produk: data.gambar_produk,
        ...(isEditing.value ? { _method: "patch" } : {}),
    })).post(url, options);
};

const deleteProduct = (id) => {
    if (window.confirm("Hapus produk ini?")) {
        router.delete(`/produk/${id}`, { preserveScroll: true });
    }
};

const handleFileChange = (event) => {
    const file = event.target.files?.[0];
    form.gambar_produk = file || null;
    form.imageName = file?.name || "";
};

const verifyOrder = (order) => {
    if (order.status === "Menunggu verifikasi" && window.confirm(`Konfirmasi pesanan ${order.id}?`)) {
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
      <button class="btn-cyan" @click="resetForm(); activeTab = 'produk'">
        + Tambah produk
      </button>
    </template>

    <!-- Segmented Tabs (Produk | Pesanan masuk · 7) -->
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
        <div v-if="activeTab === 'produk'" class="row g-3 align-items-start">
            <!-- Kolom Kiri: Filter & Tabel Produk -->
            <div class="col-12 col-xl-8">
                <div class="card-panel">
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"
                    >
                        <div
                            class="d-flex flex-wrap align-items-center gap-2 flex-grow-1"
                        >
                            <input
                                v-model="searchQuery"
                                type="text"
                                class="form-control custom-input"
                                style="max-width: 260px"
                                placeholder="Cari nama produk"
                            />
                            <select
                                v-model="statusFilter"
                                class="form-select custom-input"
                                style="max-width: 170px"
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
                        </div>
                        <div class="text-secondary" style="font-size: 13px">
                            {{ filteredProducts.length }} produk
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0 custom-table">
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
                                            class="status-pill"
                                            :class="`pill-${getProductStatus(item.stock).type}`"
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
                </div>
            </div>

            <!-- Kolom Kanan: Form Tambah / Edit Produk -->
            <div class="col-12 col-xl-4">
                <div class="card-panel">
                    <h6 class="fw-bold mb-3" style="font-size: 15px">
                        {{ isEditing ? "Edit produk" : "Tambah / edit produk" }}
                    </h6>

                    <form @submit.prevent="saveProduct">
                        <div class="mb-3">
                            <label class="form-label custom-label"
                                >Nama produk</label
                            >
                            <input
                                v-model="form.name"
                                type="text"
                                class="form-control custom-input"
                                placeholder="Contoh: Kaos HIMATIF"
                                required
                            />
                            <div v-if="form.errors.nama_produk" class="text-danger mt-1" style="font-size: 11.5px">
                                {{ form.errors.nama_produk }}
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label custom-label"
                                    >Harga (Rp)</label
                                >
                                <input
                                    v-model="form.price"
                                    type="number"
                                    min="0"
                                    class="form-control custom-input"
                                    required
                                />
                                <div v-if="form.errors.harga_produk" class="text-danger mt-1" style="font-size: 11.5px">
                                    {{ form.errors.harga_produk }}
                                </div>
                            </div>
                            <div class="col-5">
                                <label class="form-label custom-label"
                                    >Stok</label
                                >
                                <input
                                    v-model="form.stock"
                                    type="number"
                                    min="0"
                                    class="form-control custom-input"
                                    required
                                />
                                <div v-if="form.errors.stok_produk" class="text-danger mt-1" style="font-size: 11.5px">
                                    {{ form.errors.stok_produk }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label custom-label"
                                >Deskripsi</label
                            >
                            <textarea
                                v-model="form.desc"
                                rows="3"
                                class="form-control custom-input"
                                placeholder="Bahan, ukuran, dan keterangan lain"
                            ></textarea>
                            <div v-if="form.errors.deskripsi_produk" class="text-danger mt-1" style="font-size: 11.5px">
                                {{ form.errors.deskripsi_produk }}
                            </div>
                        </div>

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

                        <div class="d-flex align-items-center gap-2 mb-3">
                          <button type="submit" class="btn-cyan flex-grow-1">
                            Simpan produk
                          </button>
                          <button type="button" class="btn-cancel" @click="resetForm">
                            Batal
                          </button>
                        </div>

                        <p
                            class="mb-0 text-secondary"
                            style="font-size: 11.5px; line-height: 1.45"
                        >
                            Pembayaran dikonfirmasi lewat WhatsApp dan
                            pengambilan barang dilakukan di sekretariat HIMATIF.
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- TAB 2: PESANAN MASUK -->
        <div v-else class="card-panel">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold mb-0">Daftar Pesanan Masuk</h6>
                <span class="text-secondary" style="font-size: 13px"
                    >{{ incomingOrders.length }} pesanan</span
                >
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0 custom-table">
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
                                    class="status-pill"
                                    :class="{
                                        'pill-warning':
                                            order.status ===
                                            'Menunggu verifikasi',
                                        'pill-success':
                                            order.status === 'Sudah diambil',
                                        'pill-neutral':
                                            order.status !== 'Menunggu verifikasi' && order.status !== 'Sudah diambil',
                                    }"
                                >
                                    {{ order.status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button
                                    v-if="order.status === 'Menunggu verifikasi'"
                                    class="btn-himatif py-1 px-3"
                                    style="font-size: 12px"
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
        </div>
    </AdminLayout>
</template>

<style scoped>
.btn-cyan {
  background-color: #00A3FF;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 13.5px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.15s ease;
}

.btn-cyan:hover {
  background-color: #008be5;
  color: #ffffff;
}

.tab-switcher {
    display: inline-flex;
    background-color: #e8ecef;
    padding: 4px;
    border-radius: 10px;
    gap: 4px;
}

.tab-btn {
    border: none;
    background: transparent;
    padding: 6px 16px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 500;
    color: #4b5563;
    transition: all 0.15s ease;
}

.tab-btn.active {
    background-color: #ffffff;
    color: #111827;
    font-weight: 600;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
}

.custom-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 6px;
}

.custom-input {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    font-size: 13px;
    padding: 8px 12px;
    color: #111827;
}

.custom-input:focus {
    border-color: #0f765e;
    box-shadow: 0 0 0 3px rgba(15, 118, 94, 0.12);
}

.custom-table th {
    font-size: 11px;
    font-weight: 600;
    color: #6b7280;
    letter-spacing: 0.4px;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 10px;
}

.custom-table td {
    font-size: 13px;
    padding: 13px 8px;
    border-bottom: 1px solid #f3f4f6;
}

.custom-table tbody tr:last-child td {
    border-bottom: none;
}

.prod-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background-color: #e6f4f1;
    color: #0f765e;
    font-size: 11.5px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.status-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
}

.pill-success {
    background-color: #d1fae5;
    color: #0f765e;
}
.pill-warning {
    background-color: #fef3c7;
    color: #b45309;
}
.pill-danger {
    background-color: #fee2e2;
    color: #b91c1c;
}
.pill-neutral {
    background-color: #f3f4f6;
    color: #4b5563;
}

.action-icon-btn {
    width: 30px;
    height: 30px;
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

.upload-dropzone {
    border: 1.5px dashed #d1d5db;
    border-radius: 10px;
    padding: 20px 14px;
    cursor: pointer;
    background-color: #fafafa;
    transition: all 0.15s ease;
}

.upload-dropzone:hover {
    border-color: #0f765e;
    background-color: #f4fbf9;
}

.btn-cancel {
    border: 1px solid #e5e7eb;
    background-color: #ffffff;
    color: #374151;
    border-radius: 8px;
    padding: 8px 18px;
    font-size: 13.5px;
    font-weight: 600;
}

.btn-cancel:hover {
    background-color: #f9fafb;
}
</style>
