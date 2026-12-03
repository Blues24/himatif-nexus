<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { resolveStorageUrl } from "@/utils/storageUrl";

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ q: "" }),
    },
    lowStock: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const canManageProducts = computed(() =>
    ["bph", "danus"].includes(page.props.auth?.user?.role_slug),
);

const brokenImages = ref({});
const markImageBroken = (id) => {
    brokenImages.value = { ...brokenImages.value, [id]: true };
};

// State Kategori, Filter, Pencarian, & Urutan
const activeCategory = ref("Semua");
const searchQuery = ref(props.filters?.q || "");
const sortBy = ref("terpopuler"); // 'terpopuler', 'termurah', 'termahal'

const categories = ["Semua", "Produk HIMATIF"];

// Gabungkan Produk DB jika ada dengan Master Merch
const allProducts = computed(() => {
    if (props.products && props.products.length > 0) {
        return props.products.map((p) => ({
            id: p.produk_id,
            title: p.nama_produk,
            category: "Produk HIMATIF",
            price: Number(p.harga_produk),
            priceFormatted: `Rp ${Number(p.harga_produk).toLocaleString("id-ID")}`,
            stock: Number(p.stok_produk),
            stockStatus: p.stok_produk > 0 ? "Ready Stock" : "Habis",
            badge: p.stok_produk > 0 ? "Tersedia" : "Habis",
            badgeClass:
                p.stok_produk > 0
                    ? "bg-emerald-600 text-white"
                    : "bg-red-600 text-white",
            image: resolveStorageUrl(p.gambar_produk),
            placeholderIcon: "🛍️",
            placeholderLabel: "OFFICIAL MERCH",
            placeholderSub: "Danus HIMATIF",
            hasSize: false,
            desc: p.deskripsi_produk || "Deskripsi belum tersedia.",
            features: [],
        }));
    }
    return [];
});

const featuredProducts = computed(() => allProducts.value.slice(0, 3));

// Filter & Sortir Produk
const filteredProducts = computed(() => {
    let result = [...allProducts.value];

    // Filter Kategori
    if (activeCategory.value !== "Semua") {
        result = result.filter(
            (item) => item.category === activeCategory.value,
        );
    }

    // Filter Pencarian
    if (searchQuery.value.trim() !== "") {
        const q = searchQuery.value.toLowerCase();
        result = result.filter(
            (item) =>
                item.title.toLowerCase().includes(q) ||
                item.desc.toLowerCase().includes(q) ||
                item.category.toLowerCase().includes(q),
        );
    }

    // Sortir
    if (sortBy.value === "termurah") {
        result.sort((a, b) => a.price - b.price);
    } else if (sortBy.value === "termahal") {
        result.sort((a, b) => b.price - a.price);
    }

    return result;
});

// Smooth Scroll ke Katalog Merch
const scrollToCatalog = () => {
    const el = document.getElementById('katalog-merch');
    if (el) {
        const navHeight = 85;
        const elementPosition = el.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - navHeight;

        window.scrollTo({
            top: offsetPosition,
            behavior: 'smooth',
        });
    }
};
</script>

<template>
    <Head title="Danus Shop & Official Merchandise - HIMATIF POLINDRA" />

    <AuthenticatedLayout>
        <div
            class="bg-gradient-to-b from-white via-slate-50 to-slate-100 min-h-screen pb-20"
        >
            <!-- Container Utama -->
            <div
                class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-10 sm:space-y-12"
            >
                <!-- 1. Featured Dark Banner Hero (Sesuai Desain Konsisten HIMATIF NEXUS) -->
                <div
                    class="relative overflow-hidden rounded-3xl sm:rounded-[36px] p-6 sm:p-10 lg:p-12 text-white shadow-2xl shadow-slate-900/40 border border-slate-800"
                    style="background-color: #13151d"
                >
                    <div
                        class="flex flex-col lg:flex-row items-center justify-between gap-8 lg:gap-12"
                    >
                        <!-- Kolom Kiri: Teks & Aksi -->
                        <div class="flex-1 w-full space-y-5 text-left">
                            <!-- Pill Badge Merch -->
                            <div
                                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 shadow-inner"
                            >
                                <span class="text-xs">🛍️</span>
                                <span
                                    class="text-[11px] sm:text-xs font-black text-[#F95700] tracking-wider uppercase"
                                >
                                    DANA USAHA & OFFICIAL MERCHANDISE HIMATIF
                                </span>
                            </div>

                            <!-- Judul Besar -->
                            <h1
                                class="text-3xl sm:text-4xl lg:text-[42px] font-black text-white tracking-tight leading-[1.18]"
                            >
                                Official Apparel & Merchandise Mahasiswa
                                Informatika<br class="hidden sm:inline" />
                            </h1>

                            <!-- Deskripsi Singkat -->
                            <p
                                class="text-xs sm:text-sm text-slate-300 font-normal leading-relaxed max-w-xl"
                            >
                                Dapatkan t-shirt eksklusif, jaket hoodie,
                                lanyard satin, dan berbagai aksesoris identitas
                                mahasiswa Teknik Informatika POLINDRA. Setiap
                                pembelian mendukung operasional kegiatan
                                himpunan.
                            </p>

                            <!-- Tombol CTA & Status Toko -->
                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <button
                                    type="button"
                                    @click="scrollToCatalog"
                                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-xs sm:text-sm text-white bg-[#F95700] hover:bg-orange-600 shadow-md shadow-orange-500/20 transition transform active:scale-95 select-none cursor-pointer"
                                >
                                    <span>Jelajahi Produk</span>
                                    <span>↓</span>
                                </button>

                                <div
                                    class="inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-white/10 border border-white/15 text-xs sm:text-sm text-slate-200 font-medium"
                                >
                                    <span
                                        class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"
                                    ></span>
                                    <span
                                        >Order Online:
                                        <strong
                                            >WhatsApp Danus Buka</strong
                                        ></span
                                    >
                                </div>

                                <Link
                                    v-if="$page.props.auth && $page.props.auth.user"
                                    :href="route('transaksi.index')"
                                    class="inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs sm:text-sm text-slate-200 font-semibold transition"
                                >
                                    <span>Riwayat Pesanan</span>
                                </Link>

                                <!-- Tombol Kelola Produk jika Admin -->
                                <Link
                                    v-if="canManageProducts"
                                    :href="route('produk.create')"
                                    class="inline-flex items-center gap-1.5 px-4 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-xs sm:text-sm text-orange-400 font-bold transition"
                                >
                                    <span>+ Tambah Produk</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Card Sorotan Merch Terpopuler -->
                        <div class="w-full lg:w-[380px] shrink-0">
                            <div
                                class="bg-[#212430]/90 backdrop-blur-md border border-slate-700/60 rounded-2xl p-5 sm:p-6 shadow-xl text-left space-y-3"
                            >
                                <div>
                                    <span
                                        class="text-[11px] font-black tracking-widest text-[#F95700] uppercase block"
                                    >
                                        SOROTAN PRODUK MERCHANDISE
                                    </span>
                                    <h3
                                        class="text-lg font-black text-white mt-0.5"
                                    >
                                        KATALOG MERCH 2026
                                    </h3>
                                </div>

                                <!-- Baris Sorotan -->
                                <div
                                    v-if="featuredProducts.length > 0"
                                    class="divide-y divide-white/10 text-xs sm:text-[13px] pt-1"
                                >
                                    <Link
                                        v-for="item in featuredProducts"
                                        :key="item.id"
                                        :href="route('produk.show', item.id)"
                                        class="w-full py-2.5 flex items-center justify-between gap-3 text-left text-slate-200 hover:text-orange-300 transition"
                                    >
                                        <span class="font-medium truncate">{{ item.title }}</span>
                                        <span class="font-bold text-orange-400 shrink-0">{{ item.priceFormatted }}</span>
                                    </Link>
                                </div>
                                <div
                                    v-else
                                    class="divide-y divide-white/10 text-xs sm:text-[13px] pt-1"
                                >
                                    <div
                                        class="py-2.5 flex items-center justify-between text-slate-200"
                                    >
                                        <span class="font-medium"
                                            >Kaos & Apparel</span
                                        >
                                        <span class="font-bold text-orange-400"
                                            >Segera Hadir</span
                                        >
                                    </div>
                                    <div
                                        class="py-2.5 flex items-center justify-between text-slate-200"
                                    >
                                        <span class="font-medium"
                                            >Aksesoris & Lanyard</span
                                        >
                                        <span class="font-bold text-orange-400"
                                            >Segera Hadir</span
                                        >
                                    </div>
                                    <div
                                        class="py-2.5 flex items-center justify-between text-slate-200"
                                    >
                                        <span class="font-medium"
                                            >Stiker & Souvenir</span
                                        >
                                        <span class="font-bold text-orange-400"
                                            >Segera Hadir</span
                                        >
                                    </div>
                                </div>

                                <!-- Info Pengambilan -->
                                <div class="pt-2">
                                    <div
                                        class="p-2.5 rounded-xl bg-white/5 border border-white/10 text-[11px] text-slate-300 flex items-center justify-between"
                                    >
                                        <span>📍 Ambil di Sekre HIMATIF</span>
                                        <span class="text-emerald-400 font-bold"
                                            >Bebas Ongkir</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Section Katalog Produk Merchandise -->
                <div id="katalog-merch" class="space-y-6 pt-2 scroll-mt-24">
                    <!-- Header Section & Search Bar -->
                    <div
                        class="flex flex-col md:flex-row md:items-end justify-between gap-4"
                    >
                        <div>
                            <span
                                class="text-xs font-black tracking-widest text-[#F95700] uppercase block mb-1"
                            >
                                KATALOG DANA USAHA
                            </span>
                            <h2
                                class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight"
                            >
                                Koleksi Merchandise HIMATIF
                            </h2>
                            <p
                                class="text-xs sm:text-sm text-slate-500 mt-1 max-w-xl"
                            >
                                Pilih apparel, seragam kemeja, kaos, dan
                                perlengkapan identitas favorit kamu dengan harga
                                mahasiswa yang terjangkau.
                            </p>
                        </div>

                        <!-- Kotak Pencarian & Sortir -->
                        <div class="flex items-center gap-3 w-full md:w-auto">
                            <div class="w-full md:w-72 relative">
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Cari kaos, hoodie, lanyard, souvenir..."
                                    class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 shadow-xs transition"
                                />
                                <svg
                                    class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                    />
                                </svg>
                            </div>

                            <select
                                v-model="sortBy"
                                class="py-2.5 pl-3 pr-8 rounded-full border border-slate-200 text-xs font-bold text-slate-700 bg-white focus:outline-none focus:border-orange-500 shadow-xs transition"
                            >
                                <option value="terpopuler">Terpopuler</option>
                                <option value="termurah">Termurah</option>
                                <option value="termahal">Termahal</option>
                            </select>
                        </div>
                    </div>

                    <!-- Filter Kategori Pills -->
                    <div
                        class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none select-none"
                    >
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            type="button"
                            @click="activeCategory = cat"
                            class="shrink-0 px-4 py-2 rounded-full text-xs font-bold transition-all duration-200"
                            :class="
                                activeCategory === cat
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200/80'
                            "
                        >
                            {{ cat }}
                        </button>
                    </div>

                    <!-- 3. Grid Kartu Produk (4 Kolom Sesuai Standar HIMATIF NEXUS) -->
                    <div
                        v-if="filteredProducts.length > 0"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6"
                    >
                        <Link
                            v-for="item in filteredProducts"
                            :key="item.id"
                            :href="route('produk.show', item.id)"
                            class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-orange-300 transition-all duration-300 overflow-hidden flex flex-col justify-between group focus:outline-none focus:ring-2 focus:ring-[#F95700]"
                        >
                            <div>
                                <!-- Thumbnail Gambar / Placeholder Gambar Elegan -->
                                <div class="p-3 pb-0">
                                    <div
                                        class="relative overflow-hidden rounded-xl aspect-[16/11] bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center"
                                    >
                                        <img
                                            v-if="item.image && !brokenImages[item.id]"
                                            :src="item.image"
                                            :alt="item.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                            loading="lazy"
                                            @error="markImageBroken(item.id)"
                                        />
                                        <!-- Placeholder Gambar Merchandise -->
                                        <div
                                            v-else
                                            class="flex flex-col items-center justify-center text-center p-4 text-slate-300"
                                        >
                                            <span class="text-3xl mb-1">{{
                                                item.placeholderIcon || "🛍️"
                                            }}</span>
                                            <span
                                                class="text-[11px] font-black tracking-wider uppercase text-slate-200"
                                                >{{
                                                    item.placeholderLabel ||
                                                    "OFFICIAL MERCH"
                                                }}</span
                                            >
                                            <span
                                                class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[190px]"
                                                >{{
                                                    item.placeholderSub ||
                                                    item.category
                                                }}</span
                                            >
                                        </div>

                                        <!-- Badge Status Produk (Kiri Atas) -->
                                        <div class="absolute top-2.5 left-2.5">
                                            <span
                                                class="inline-block px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-black uppercase tracking-wider shadow-sm"
                                                :class="item.badgeClass"
                                            >
                                                {{ item.badge }}
                                            </span>
                                        </div>

                                        <!-- Badge Kategori (Kanan Atas) -->
                                        <div class="absolute top-2.5 right-2.5">
                                            <span
                                                class="inline-block px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold bg-slate-900/80 backdrop-blur-xs text-white border border-white/20"
                                            >
                                                {{ item.category }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Konten Teks Kartu Produk -->
                                <div class="p-4 sm:p-5 space-y-2 text-left">
                                    <!-- Kategori & Stok -->
                                    <div
                                        class="flex items-center justify-between text-[11px] font-semibold text-slate-500"
                                    >
                                        <span
                                            class="text-slate-400 uppercase tracking-wider font-bold"
                                        >
                                            {{ item.stockStatus }}
                                        </span>
                                        <span class="text-slate-500">
                                            Sisa:
                                            <strong class="text-slate-800"
                                                >{{ item.stock }} pcs</strong
                                            >
                                        </span>
                                    </div>

                                    <!-- Judul Produk -->
                                    <h3
                                        class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-[#F95700] transition line-clamp-2 leading-snug"
                                    >
                                        {{ item.title }}
                                    </h3>

                                    <!-- Deskripsi Singkat -->
                                    <p
                                        class="text-xs text-slate-500 line-clamp-2 leading-relaxed"
                                    >
                                        {{ item.desc }}
                                    </p>

                                    <!-- Harga Produk -->
                                    <div
                                        class="pt-1.5 flex items-baseline justify-between border-t border-slate-100"
                                    >
                                        <div
                                            class="text-base sm:text-lg font-black text-[#F95700]"
                                        >
                                            {{ item.priceFormatted }}
                                        </div>
                                        <span
                                            v-if="item.hasSize"
                                            class="text-[10px] font-bold text-slate-400"
                                        >
                                            Size S - XXL
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Kartu: Arahkan ke Form Pemesanan Produk -->
                            <div
                                class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 flex items-center justify-between gap-2 border-t border-slate-100"
                            >
                                <span
                                    class="text-xs font-bold text-slate-900 group-hover:text-[#F95700] transition flex items-center gap-1.5"
                                >
                                    <span>{{ item.stock > 0 ? "Pesan Produk" : "Lihat Produk" }}</span>
                                </span>
                                <span
                                    class="text-slate-400 group-hover:text-[#F95700] group-hover:translate-x-1 transition text-sm"
                                >
                                    →
                                </span>
                            </div>
                        </Link>
                    </div>

                    <!-- State Kosong jika Tidak Ada Produk -->
                    <div
                        v-else
                        class="text-center py-16 bg-white rounded-3xl border border-slate-200/80 p-8"
                    >
                        <div class="text-4xl mb-3">🔍</div>
                        <h3 class="text-lg font-bold text-slate-800">
                            Tidak ada produk yang cocok
                        </h3>
                        <p
                            class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto"
                        >
                            Coba ubah filter kategori atau gunakan kata kunci
                            pencarian yang lain.
                        </p>
                        <button
                            type="button"
                            @click="
                                activeCategory = 'Semua';
                                searchQuery = '';
                                sortBy = 'terpopuler';
                            "
                            class="mt-4 px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition"
                        >
                            Reset Filter
                        </button>
                    </div>
                </div>

                <!-- 3. Keuntungan Berbelanja di HIMATIF Merch Shop -->
                <div
                    class="rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-10 shadow-xs space-y-6 text-left"
                >
                    <div>
                        <span
                            class="text-xs font-black tracking-widest text-[#F95700] uppercase block mb-1"
                        >
                            KENAPA BELANJA DI DANUS HIMATIF?
                        </span>
                        <h3
                            class="text-xl sm:text-2xl font-black text-slate-900"
                        >
                            Keuntungan & Standar Merchandise Resmi
                        </h3>
                    </div>

                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 pt-2"
                    >
                        <div
                            class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2"
                        >
                            <span class="text-2xl">🏛️</span>
                            <h4 class="text-sm font-bold text-slate-900">
                                Resmi & Berstandar
                            </h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Seluruh merchandise dan atribut dirancang resmi
                                oleh pengurus HIMATIF POLINDRA.
                            </p>
                        </div>
                        <div
                            class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2"
                        >
                            <span class="text-2xl">⭐</span>
                            <h4 class="text-sm font-bold text-slate-900">
                                Bahan Pilihan Terbaik
                            </h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Menggunakan bahan kain katun combed reaktif,
                                bordir komputer presisi, dan sablon awet.
                            </p>
                        </div>
                        <div
                            class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2"
                        >
                            <span class="text-2xl">🤝</span>
                            <h4 class="text-sm font-bold text-slate-900">
                                Ambil Langsung di Kampus
                            </h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Pengambilan barang dapat dilakukan langsung di
                                Sekretariat HIMATIF tanpa biaya ongkos kirim.
                            </p>
                        </div>
                        <div
                            class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2"
                        >
                            <span class="text-2xl">❤️</span>
                            <h4 class="text-sm font-bold text-slate-900">
                                Dukung Kegiatan Ormawa
                            </h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Keuntungan penjualan disalurkan untuk pendanaan
                                program kerja dan lomba mahasiswa.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
