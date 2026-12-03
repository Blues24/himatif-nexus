<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { resolveStorageUrl } from '@/utils/storageUrl';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const page = usePage();
const canManageInventory = computed(() =>
    ['bph', 'manset'].includes(page.props.auth?.user?.role_slug),
);

const brokenImages = ref({});
const markImageBroken = (id) => {
    brokenImages.value = { ...brokenImages.value, [id]: true };
};

// State Filter Status, Kondisi & Pencarian
const activeStatusFilter = ref('semua'); // 'semua', 'tersedia', 'disewa'
const searchQuery = ref('');

const conditionLabel = (kondisi) => ({
    baik: 'Baik',
    rusak: 'Rusak',
    hilang: 'Hilang',
}[kondisi] || kondisi || 'Baik');

const inventoryList = computed(() => {
    if (!props.items || props.items.length === 0) {
        return [];
    }

    return props.items.map((item) => {
        const stockCount = Number(item.stok ?? 0);
        const isGood = (item.kondisi || 'baik') === 'baik';
        const isAvailable = isGood && stockCount > 0;

        return {
            id: item.inventaris_id,
            code: `INV-${String(item.inventaris_id).padStart(3, '0')}`,
            title: item.nama_barang,
            category: 'Inventaris HIMATIF',
            status: isAvailable ? 'tersedia' : 'disewa',
            statusLabel: !isGood ? conditionLabel(item.kondisi) : isAvailable ? 'Tersedia' : 'Sedang Disewa',
            statusBadgeClass: !isGood
                ? 'bg-red-600 text-white'
                : isAvailable
                    ? 'bg-emerald-600 text-white'
                    : 'bg-amber-500 text-white',
            condition: conditionLabel(item.kondisi),
            stockCount,
            stock: `${stockCount} Unit Tersedia`,
            price: 'Bebas Ormawa / Tarif Khusus',
            image: resolveStorageUrl(item.gambar_barang),
            placeholderIcon: '📦',
            placeholderLabel: 'DOKUMENTASI ALAT',
            placeholderSub: 'Inventaris HIMATIF',
            desc: `Kondisi ${conditionLabel(item.kondisi).toLowerCase()} · Pengambilan di Sekretariat HIMATIF.`,
        };
    });
});

// Filter Inventaris
const filteredInventory = computed(() => {
    let result = inventoryList.value;

    // Filter Status Ketersediaan
    if (activeStatusFilter.value !== 'semua') {
        result = result.filter(item => item.status === activeStatusFilter.value);
    }

    // Filter Pencarian
    if (searchQuery.value.trim() !== '') {
        const q = searchQuery.value.toLowerCase();
        result = result.filter(
            item =>
                item.title.toLowerCase().includes(q) ||
                item.code.toLowerCase().includes(q) ||
                item.condition.toLowerCase().includes(q)
        );
    }

    return result;
});

// Hitung Jumlah
const countAll = computed(() => inventoryList.value.length);
const countAvailable = computed(() => inventoryList.value.filter(item => item.status === 'tersedia').length);
const countLoaned = computed(() => inventoryList.value.filter(item => item.status === 'disewa').length);

// Smooth Scroll ke Katalog Alat
const scrollToCatalog = () => {
    const el = document.getElementById('katalog-alat');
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
    <Head title="Penyewaan Inventaris & Peralatan - HIMATIF POLINDRA" />

    <AuthenticatedLayout>
        <div class="bg-gradient-to-b from-white via-slate-50 to-slate-100 min-h-screen pb-20">
            <!-- Container Utama -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-10 sm:space-y-12">
                
                <!-- 1. Featured Dark Banner Hero (Sesuai Desain Konsisten HIMATIF NEXUS) -->
                <div
                    class="relative overflow-hidden rounded-3xl sm:rounded-[36px] p-6 sm:p-10 lg:p-12 text-white shadow-2xl shadow-slate-900/40 border border-slate-800"
                    style="background-color: #13151D;"
                >
                    <div class="flex flex-col lg:flex-row items-center justify-between gap-8 lg:gap-12">
                        <!-- Kolom Kiri: Teks & Aksi -->
                        <div class="flex-1 w-full space-y-5 text-left">
                            <!-- Pill Badge Layanan -->
                            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 shadow-inner">
                                <span class="text-xs">📦</span>
                                <span class="text-[11px] sm:text-xs font-black text-[#F95700] tracking-wider uppercase">
                                    LAYANAN PENYEWAAN INVENTARIS & ALAT HIMATIF
                                </span>
                            </div>

                            <!-- Judul Besar -->
                            <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-black text-white tracking-tight leading-[1.18]">
                                Fasilitas Penyewaan Peralatan & Aset Organisasi<br class="hidden sm:inline" />
                            </h1>

                            <!-- Deskripsi Singkat -->
                            <p class="text-xs sm:text-sm text-slate-300 font-normal leading-relaxed max-w-xl">
                                Layanan penyewaan perlengkapan operasional HIMATIF POLINDRA untuk mendukung kegiatan kepanitiaan ormawa, praktikum, dan agenda kemahasiswaan.
                            </p>

                            <!-- Tombol CTA & Status Layanan -->
                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <button
                                    type="button"
                                    @click="scrollToCatalog"
                                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-xs sm:text-sm text-white bg-[#F95700] hover:bg-orange-600 shadow-md shadow-orange-500/20 transition transform active:scale-95 select-none cursor-pointer"
                                >
                                    <span>Lihat Katalog Alat</span>
                                    <span>↓</span>
                                </button>

                                <div class="inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-white/10 border border-white/15 text-xs sm:text-sm text-slate-200 font-medium">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                    <span>Status Layanan: <strong>Buka untuk Pengajuan</strong></span>
                                </div>

                                <Link
                                    v-if="canManageInventory"
                                    :href="route('inventaris.create')"
                                    class="inline-flex items-center gap-1.5 px-4 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-xs sm:text-sm text-orange-400 font-bold transition"
                                >
                                    <span>+ Tambah Alat</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Card Ringkasan Prosedur Penyewaan -->
                        <div class="w-full lg:w-[380px] shrink-0">
                            <div class="bg-[#212430]/90 backdrop-blur-md border border-slate-700/60 rounded-2xl p-5 sm:p-6 shadow-xl text-left space-y-3">
                                <div>
                                    <span class="text-[11px] font-black tracking-widest text-[#F95700] uppercase block">
                                        ALUR SINGKAT PENYEWAAN
                                    </span>
                                    <h3 class="text-lg font-black text-white mt-0.5">
                                        PROSEDUR SEWA ALAT
                                    </h3>
                                </div>

                                <!-- Langkah Prosedur -->
                                <div class="divide-y divide-white/10 text-xs sm:text-[13px] pt-1">
                                    <div class="py-2 flex items-start gap-2.5 text-slate-200">
                                        <span class="w-5 h-5 rounded-full bg-orange-500/20 text-orange-400 font-bold flex items-center justify-center shrink-0 text-[11px]">1</span>
                                        <span class="font-medium">Pilih alat & cek ketersediaan stok di katalog</span>
                                    </div>
                                    <div class="py-2 flex items-start gap-2.5 text-slate-200">
                                        <span class="w-5 h-5 rounded-full bg-orange-500/20 text-orange-400 font-bold flex items-center justify-center shrink-0 text-[11px]">2</span>
                                        <span class="font-medium">Isi formulir pengajuan minimal H-3 sebelum acara</span>
                                    </div>
                                    <div class="py-2 flex items-start gap-2.5 text-slate-200">
                                        <span class="w-5 h-5 rounded-full bg-orange-500/20 text-orange-400 font-bold flex items-center justify-center shrink-0 text-[11px]">3</span>
                                        <span class="font-medium">Konfirmasi & ambil alat di Sekretariat HIMATIF</span>
                                    </div>
                                </div>

                                <!-- Info Sekretariat -->
                                <div class="pt-2">
                                    <div class="p-2.5 rounded-xl bg-white/5 border border-white/10 text-[11px] text-slate-300 flex items-center justify-between">
                                        <span>📍 Sekre HIMATIF POLINDRA</span>
                                        <span class="text-orange-400 font-bold">08:00 - 16:00 WIB</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Section Katalog Inventaris -->
                <div id="katalog-alat" class="space-y-6 pt-2 scroll-mt-24">
                    
                    <!-- Header Section & Search Bar -->
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                        <div>
                            <span class="text-xs font-black tracking-widest text-[#F95700] uppercase block mb-1">
                                KATALOG PERALATAN & ASET
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                Daftar Inventaris HIMATIF
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-xl">
                                Temukan berbagai perlengkapan audio, proyektor, kelistrikan, hingga logistik panggung yang tersedia untuk disewa.
                            </p>
                        </div>

                        <!-- Kotak Pencarian -->
                        <div class="w-full md:w-80 relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari nama alat, kode, kategori..."
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 shadow-xs transition"
                            />
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>

                    <!-- Filter Status Ketersediaan -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5 p-1 bg-slate-100/90 rounded-2xl w-fit border border-slate-200/80">
                            <button
                                type="button"
                                @click="activeStatusFilter = 'semua'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition"
                                :class="activeStatusFilter === 'semua' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            >
                                Semua ({{ countAll }})
                            </button>
                            <button
                                type="button"
                                @click="activeStatusFilter = 'tersedia'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1"
                                :class="activeStatusFilter === 'tersedia' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            >
                                <span>Tersedia ({{ countAvailable }})</span>
                            </button>
                            <button
                                type="button"
                                @click="activeStatusFilter = 'disewa'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1"
                                :class="activeStatusFilter === 'disewa' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            >
                                <span>Disewa ({{ countLoaned }})</span>
                            </button>
                        </div>
                    </div>

                    <!-- 3. Grid Kartu Inventaris (4 Kolom Sesuai Desain Konsisten) -->
                    <div v-if="filteredInventory.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
                        <Link
                            v-for="item in filteredInventory"
                            :key="item.id"
                            :href="route('penyewaan-inventaris.show', item.id)"
                            class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-orange-300 transition-all duration-300 overflow-hidden flex flex-col justify-between group focus:outline-none focus:ring-2 focus:ring-[#F95700]"
                        >
                            <div>
                                <!-- Thumbnail Gambar / Placeholder dengan Badge Status & Kategori -->
                                <div class="p-3 pb-0">
                                    <div class="relative overflow-hidden rounded-xl aspect-[16/10] bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center">
                                        <img
                                            v-if="item.image && !brokenImages[item.id]"
                                            :src="item.image"
                                            :alt="item.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                            loading="lazy"
                                            @error="markImageBroken(item.id)"
                                        />
                                        <!-- Placeholder Gambar Elegan -->
                                        <div v-else class="flex flex-col items-center justify-center text-center p-4 text-slate-300">
                                            <span class="text-3xl mb-1">{{ item.placeholderIcon || '📦' }}</span>
                                            <span class="text-[11px] font-black tracking-wider uppercase text-slate-200">{{ item.placeholderLabel || 'DOKUMENTASI ALAT' }}</span>
                                            <span class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[190px]">{{ item.placeholderSub || item.code }}</span>
                                        </div>

                                        <!-- Badge Status Ketersediaan (Kiri Atas) -->
                                        <div class="absolute top-2.5 left-2.5">
                                            <span
                                                class="inline-block px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-black uppercase tracking-wider shadow-sm"
                                                :class="item.statusBadgeClass"
                                            >
                                                {{ item.statusLabel }}
                                            </span>
                                        </div>

                                        <!-- Badge Kategori (Kanan Atas) -->
                                        <div class="absolute top-2.5 right-2.5">
                                            <span class="inline-block px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold bg-slate-900/80 backdrop-blur-xs text-white border border-white/20">
                                                {{ item.category }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Konten Teks Kartu -->
                                <div class="p-4 sm:p-5 space-y-2 text-left">
                                    <!-- Kode & Kondisi -->
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                                        <span class="font-mono text-orange-600 font-bold bg-orange-50 px-2 py-0.5 rounded-md border border-orange-100">
                                            {{ item.code }}
                                        </span>
                                        <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md font-medium">
                                            ✓ {{ item.condition }}
                                        </span>
                                    </div>

                                    <!-- Judul Alat -->
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-[#F95700] transition line-clamp-2 leading-snug">
                                        {{ item.title }}
                                    </h3>

                                    <!-- Deskripsi Singkat -->
                                    <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                        {{ item.desc }}
                                    </p>

                                    <!-- Info Stok & Tarif -->
                                    <div class="pt-1 flex items-center justify-between text-[11px] font-semibold text-slate-600 border-t border-slate-100">
                                        <span class="text-slate-500">Stok: <strong>{{ item.stock }}</strong></span>
                                        <span class="text-orange-600 font-bold">{{ item.price }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Kartu -->
                            <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 flex items-center justify-between border-t border-slate-100">
                                <span class="text-xs font-bold text-slate-900 group-hover:text-[#F95700] transition">
                                    {{ item.status === 'tersedia' ? 'Ajukan Penyewaan' : 'Lihat Detail Alat' }}
                                </span>
                                <span class="text-slate-400 group-hover:text-[#F95700] group-hover:translate-x-1 transition text-sm">
                                    →
                                </span>
                            </div>
                        </Link>
                    </div>

                    <!-- State Kosong jika Tidak Ada Alat yang Cocok -->
                    <div v-else class="text-center py-16 bg-white rounded-3xl border border-slate-200/80 p-8">
                        <div class="text-4xl mb-3">🔍</div>
                        <h3 class="text-lg font-bold text-slate-800">Tidak ada peralatan yang sesuai</h3>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto">
                            Coba ubah filter status ketersediaan atau gunakan kata kunci pencarian yang lain.
                        </p>
                        <button
                            type="button"
                            @click="activeStatusFilter = 'semua'; searchQuery = ''"
                            class="mt-4 px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition"
                        >
                            Reset Filter
                        </button>
                    </div>

                </div>

                <!-- 4. Ketentuan & SOP Penyewaan Inventaris (Informasi Edukatif) -->
                <div class="rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-10 shadow-xs space-y-6 text-left">
                    <div>
                        <span class="text-xs font-black tracking-widest text-[#F95700] uppercase block mb-1">
                            PANDUAN & KETENTUAN
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900">
                            Syarat & Ketentuan Penyewaan Inventaris
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 pt-2">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2">
                            <span class="text-2xl">⏳</span>
                            <h4 class="text-sm font-bold text-slate-900">Pengajuan Minimal H-3</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Pengajuan jadwal penyewaan dilakukan paling lambat 3 hari sebelum waktu kegiatan dimulai.
                            </p>
                        </div>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2">
                            <span class="text-2xl">🪪</span>
                            <h4 class="text-sm font-bold text-slate-900">Jaminan Identitas / KTM</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Penyewa wajib melampirkan kartu tanda mahasiswa (KTM) atau surat izin kegiatan resmi ormawa.
                            </p>
                        </div>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2">
                            <span class="text-2xl">🛡️</span>
                            <h4 class="text-sm font-bold text-slate-900">Tanggung Jawab Kondisi</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Peralatan harus dikembalikan dalam kondisi bersih, utuh, dan berfungsi normal seperti saat serah terima.
                            </p>
                        </div>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-2">
                            <span class="text-2xl">🔄</span>
                            <h4 class="text-sm font-bold text-slate-900">Pengembalian Tepat Waktu</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Pengembalian dilakukan sesuai tenggat waktu yang disepakati untuk kenyamanan penyewa berikutnya.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </AuthenticatedLayout>
</template>
