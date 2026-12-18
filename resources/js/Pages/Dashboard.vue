<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref, onMounted, onUnmounted, nextTick, watch } from "vue";
import { buildHomeActivities } from "@/utils/homeFeed";
import { initHomeMotion, prefersReducedMotion } from "@/utils/homeMotion";

const props = defineProps({
    latestKegiatans: { type: Array, default: () => [] },
    latestArticles: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || { name: "Tamu" });
const isLoggedIn = computed(() => !!page.props.auth?.user);
const canAccessAdmin = computed(() =>
    ["bph", "infokom", "danus", "manset"].includes(page.props.auth?.user?.role_slug),
);
const canManageContent = computed(() =>
    ["bph", "infokom"].includes(page.props.auth?.user?.role_slug),
);

const activityFilter = ref("semua");
const brokenImages = ref({});
const markImageBroken = (key) => {
    brokenImages.value = { ...brokenImages.value, [key]: true };
};

// Data Galeri Dokumentasi (Bangga Menjadi Bagian Dari Kami)
const galleryPhotos = [
    {
        src: "/images/galeri-1.jpg",
        alt: "LKMM-D 2026",
        title: "Kaderisasi LKMM-D 2026",
    },
    {
        src: "/images/galeri-2.jpg",
        alt: "Keluarga Besar Mahasiswa Informatika",
        title: "Kebersamaan & Solidaritas Informatika",
    },
    {
        src: "/images/galeri-3.jpg",
        alt: "Aksi Semangat dan Kaderisasi",
        title: "Semangat Kaderisasi & Yel-Yel Mahasiswa",
    },
    {
        src: "/images/hero-pengurus.jpg",
        alt: "Pengurus Lengkap Periode 2025/2026",
        title: "Keluarga Besar Pengurus HIMATIF 18",
    },
    {
        src: "/images/aktivitas-workshop.jpg",
        alt: "Pelatihan dan Workshop Teknologi",
        title: "Workshop Web Dev Laravel 13 & AI",
    },
    {
        src: "/images/aktivitas-itcast.jpg",
        alt: "Informatics Care & Bakti Sosial",
        title: "IT CAST Caring and Sharing",
    },

    {
        src: "/images/galeri-4.jpg",
        alt: "PKPS",
        title: "Semangat Jargon Kegiatan PKPS 2026",
    },
];

// Carousel Kontrol & Auto Scroll 2 Detik
const galleryContainer = ref(null);
const currentSlideIndex = ref(0);
const isHovering = ref(false);
let autoScrollTimer = null;

const scrollNext = () => {
    if (!galleryContainer.value) return;
    const nextIndex = (currentSlideIndex.value + 1) % galleryPhotos.length;
    scrollToSlide(nextIndex);
};

const scrollPrev = () => {
    if (!galleryContainer.value) return;
    const prevIndex = (currentSlideIndex.value - 1 + galleryPhotos.length) % galleryPhotos.length;
    scrollToSlide(prevIndex);
};

const scrollToSlide = (index) => {
    if (!galleryContainer.value) return;
    const container = galleryContainer.value;
    const cardWidth = container.firstElementChild?.clientWidth || 340;
    const gap = 20;
    container.scrollTo({ left: index * (cardWidth + gap), behavior: "smooth" });
    currentSlideIndex.value = index;
};

const startAutoScroll = () => {
    stopAutoScroll();
    autoScrollTimer = setInterval(() => {
        if (!isHovering.value) {
            scrollNext();
        }
    }, 2000); // Otomatis scroll tiap 2 detik
};

const stopAutoScroll = () => {
    if (autoScrollTimer) {
        clearInterval(autoScrollTimer);
        autoScrollTimer = null;
    }
};

let motionController = null;

onMounted(() => {
    startAutoScroll();
    nextTick(() => {
        if (typeof window === 'undefined') return;
        motionController = initHomeMotion();
        motionController.playHeroEntrance();
        motionController.setupMegaphoneFloat();
        motionController.setupHeroPhotoDrift();
        motionController.setupCTAArrowMicrointeraction();
    });
});

onUnmounted(() => {
    stopAutoScroll();
    if (motionController) {
        motionController.destroy();
        motionController = null;
    }
});

// Keep agenda cards visible after filter changes.
watch(activityFilter, async () => {
    await nextTick();
    if (motionController) {
        motionController.revealAgenda();
    }
});

// Smooth Scroll ke Fitur / Layanan
const scrollToLayanan = () => {
    const el = document.getElementById('layanan');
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

// Data Layanan HIMATIF (Fitur Yang Tersedia - Sesuai Mockup Referensi)
const himatifServices = [
    {
        category: "MANAJEMEN SEKRETARIAT",
        title: "Penyewaan Inventaris",
        desc: "Layanan penyewaan proyektor, sound system, kamera, hingga perlengkapan kepanitiaan kampus.",
        btnText: "Ajukan Penyewaan",
        href: route("penyewaan-inventaris"),
        iconType: "box",
    },
    {
        category: "DANA USAHA (DANUS)",
        title: "HIMATIF – Merch Shop",
        desc: "Katalog t-shirt eksklusif, hoodie, lanyard, stiker, dan aksesoris identitas mahasiswa Teknik Informatika.",
        btnText: "Kunjungi Katalog",
        href: route("produk.index"),
        iconType: "bag",
    },
    {
        category: "KOMPETISI & PRESTASI",
        title: "Info Seputar Lomba",
        desc: "Kurasi informasi lomba Hackathon, UI/UX, Competitive Programming, dan pendampingan delegasi tim mahasiswa.",
        btnText: "Lihat Info Lomba",
        href: route("informasi"),
        iconType: "sparkles",
    },
    {
        category: "EDUKASI & LITERASI",
        title: "Materi & Bank Soal Study Club",
        desc: "Akses gratis modul pembelajaran pemrograman, arsip soal UTS/UAS, dan rekaman materi Study Club HIMATIF.",
        btnText: "Buka Modul Belajar",
        href: route("informasi"),
        iconType: "book",
    },
];

// Data Aktivitas / Program Kerja & Informasi Terkini tersinkronisasi dari database
const activities = computed(() =>
    buildHomeActivities(
        props.latestKegiatans,
        props.latestArticles,
        activityFilter.value,
        4,
    ),
);

const activityFilterOptions = computed(() => [
    {
        value: "semua",
        label: "Semua",
        count:
            (props.latestKegiatans?.length || 0) +
            (props.latestArticles?.length || 0),
    },
    {
        value: "kegiatan",
        label: "Kegiatan",
        count: props.latestKegiatans?.length || 0,
    },
    {
        value: "informasi",
        label: "Informasi",
        count: props.latestArticles?.length || 0,
    },
]);
</script>

<template>
    <Head title="Beranda - HIMATIF POLINDRA" />

    <AuthenticatedLayout>
        <div
            class="bg-gradient-to-b from-white via-slate-50 to-slate-100 min-h-screen pb-16"
        >
            <!-- Container Utama -->
            <div
                class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 space-y-8"
            >
                <!-- Status Bar Admin jika Login -->
                <div v-if="isLoggedIn" class="p-3.5 px-5 rounded-2xl bg-slate-900 text-white flex flex-wrap gap-2 items-center justify-between text-xs sm:text-sm shadow-md">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"
                        ></span>
                        <span
                            >Halo,
                            <strong class="text-orange-400">{{
                                user.nama || user.name
                            }}</strong>
                            <span v-if="canAccessAdmin">(Sesi Admin Aktif)</span></span
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <Link v-if="canAccessAdmin" :href="route('admin.dashboard.index')" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-[#F95700] hover:bg-orange-600 text-white transition shadow-xs">
                            Buka Panel Admin →
                        </Link>
                        <Link :href="route('profile.edit')" class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 transition">
                            Kelola Akun
                        </Link>
                    </div>
                </div>

                <!-- 1. Hero Section dengan Foto Pengurus (Background + Opacity) & Teks HTML di Atasnya -->
                <div
                    class="relative overflow-hidden rounded-3xl border border-slate-200/90 shadow-xl bg-white min-h-[420px] sm:min-h-[460px] flex items-center"
                >
                    <!-- Foto Pengurus sebagai Background dengan Opacity -->
                    <div class="absolute inset-0 z-0">
                        <img
                            src="/images/hero-pengurus.jpg"
                            alt="Background Pengurus HIMATIF"
                            class="hero-photo-drift w-full h-full object-cover object-center opacity-40 select-none pointer-events-none"
                        />
                        <!-- Soft White Gradient Wash agar teks di atasnya sangat kontras & terbaca jelas -->
                        <div
                            class="absolute inset-0 bg-gradient-to-r from-white/90 via-white/75 to-white/30"
                        ></div>
                    </div>

                    <!-- Teks & Elemen HTML di atas Foto (z-10) -->
                    <div
                        class="relative z-10 w-full p-6 sm:p-10 lg:p-14 grid grid-cols-1 md:grid-cols-12 gap-8 items-center"
                    >
                        <!-- Kolom Kiri: Teks & Tombol -->
                        <div
                            class="md:col-span-8 lg:col-span-8 space-y-4 sm:space-y-5 text-left"
                        >
                            <!-- Pill Badge -->
                            <div
                                class="period-badge inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/95 border border-slate-300 shadow-xs backdrop-blur-xs"
                            >
                                <span
                                    class="w-2.5 h-2.5 rounded-full bg-[#F95700]"
                                ></span>
                                <span
                                    class="text-[11px] sm:text-xs font-bold text-slate-800 tracking-wider uppercase"
                                >
                                    PERIODE KEPENGURUSAN 2025/2026 • HIMATIF 18
                                </span>
                            </div>

                            <!-- Judul Utama -->
                            <h1
                                class="hero-title text-3xl sm:text-5xl lg:text-[54px] font-black text-slate-900 tracking-tight leading-none"
                            >
                                Himpunan Mahasiswa
                                <span class="block text-[#F95700] mt-1 sm:mt-2"
                                    >Teknik Informatika</span
                                >
                            </h1>

                            <!-- Deskripsi Singkat -->
                            <p
                                class="hero-description text-xs sm:text-sm lg:text-base text-slate-600 max-w-xl font-normal leading-relaxed"
                            >
                                Wadah kolaborasi, akselerasi riset terapan, dan
                                pemberdayaan talenta teknologi mahasiswa
                                Informatika. Bersama mencetak inovator kompeten
                                berintegritas tinggi menuju lanskap digital
                                global.
                            </p>

                            <!-- Tombol Aksi Hero -->
                            <div class="hero-cta pt-2 flex flex-wrap gap-3 sm:gap-4 items-center">
                                <button
                                    type="button"
                                    @click="scrollToLayanan"
                                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-xs sm:text-sm text-white bg-gradient-to-r from-[#F95700] to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-md shadow-orange-500/25 transition transform active:scale-95 select-none cursor-pointer"
                                >
                                    <span>Jelajahi Program</span>
                                    <span>→</span>
                                </button>
                                <Link
                                    :href="route('kegiatan.index')"
                                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-xs sm:text-sm text-slate-800 bg-white hover:bg-slate-50 border border-slate-200/90 shadow-xs hover:shadow transition transform active:scale-95"
                                >
                                    <span>📅 Daftar Kegiatan</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Grafis Megafon 3D dengan floating icons -->
                        <div
                            class="megaphone-wrapper hidden md:flex md:col-span-4 lg:col-span-4 justify-center items-center"
                        >
                            <img
                                src="/images/megaphone-illustration.png"
                                alt="Ilustrasi Informasi HIMATIF"
                                class="w-56 sm:w-64 lg:w-72 h-auto object-contain drop-shadow-lg select-none transform hover:scale-105 transition duration-300"
                            />
                        </div>
                    </div>
                </div>

                <!-- 2. Orange Stats Banner (Sesuai Desain Mockup) -->
                <div id="stats-banner" class="relative z-10 -mt-2 sm:-mt-4">
                    <div
                        class="bg-gradient-to-r from-[#FF5500] via-[#F95700] to-[#FF5E00] rounded-2xl sm:rounded-3xl shadow-xl shadow-orange-500/25 p-5 sm:py-6 sm:px-8"
                    >
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-6 lg:gap-0 lg:divide-x lg:divide-white/25" >
                            <!-- 1. 500+ Anggota Mahasiswa -->
                            <div
                                class="stat-block flex items-center gap-3.5 sm:gap-4 lg:pr-6"
                            >
                                <div
                                    class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white shadow-md flex items-center justify-center shrink-0"
                                >
                                    <svg
                                        class="w-6 h-6 sm:w-7 sm:h-7 text-[#F95700]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <circle cx="12" cy="7" r="3" />
                                        <circle cx="5" cy="10" r="2.5" />
                                        <circle cx="19" cy="10" r="2.5" />
                                        <path d="M7 20v-2a5 5 0 0 1 10 0v2" />
                                        <path
                                            d="M2 20v-1.5a4 4 0 0 1 3.5-3.9"
                                        />
                                        <path
                                            d="M22 20v-1.5a4 4 0 0 0-3.5-3.9"
                                        />
                                    </svg>
                                </div>
                                <div>
                                    <div
                                        class="text-xl sm:text-2xl font-black text-white tracking-tight leading-none drop-shadow-xs"
                                    >
                                        500+
                                    </div>
                                    <div
                                        class="text-xs sm:text-sm font-medium text-white/90 mt-1 sm:mt-1.5 leading-tight"
                                    >
                                        Mahasiswa Aktif
                                    </div>
                                </div>
                            </div>

                            <!-- 2. 12 Program Kerja Tahunan -->
                            <div
                                class="stat-block flex items-center gap-3.5 sm:gap-4 lg:px-6"
                            >
                                <div
                                    class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white shadow-md flex items-center justify-center shrink-0"
                                >
                                    <svg
                                        class="w-6 h-6 sm:w-7 sm:h-7 text-[#F95700]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"
                                        />
                                        <path
                                            d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"
                                        />
                                        <path
                                            d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"
                                        />
                                        <path
                                            d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"
                                        />
                                    </svg>
                                </div>
                                <div>
                                    <div
                                        class="text-xl sm:text-2xl font-black text-white tracking-tight leading-none drop-shadow-xs"
                                    >
                                        12 Program
                                    </div>
                                    <div
                                        class="text-xs sm:text-sm font-medium text-white/90 mt-1 sm:mt-1.5 leading-tight"
                                    >
                                        Kerja Tahunan
                                    </div>
                                </div>
                            </div>

                            <!-- 3. 3 Divisi Pilar Organisasi -->
                            <div
                                class="stat-block flex items-center gap-3.5 sm:gap-4 lg:px-6"
                            >
                                <div
                                    class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white shadow-md flex items-center justify-center shrink-0"
                                >
                                    <svg
                                        class="w-6 h-6 sm:w-7 sm:h-7 text-[#F95700]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <rect
                                            x="9"
                                            y="3"
                                            width="6"
                                            height="5"
                                            rx="1"
                                        />
                                        <rect
                                            x="3"
                                            y="16"
                                            width="6"
                                            height="5"
                                            rx="1"
                                        />
                                        <rect
                                            x="15"
                                            y="16"
                                            width="6"
                                            height="5"
                                            rx="1"
                                        />
                                        <path d="M12 8v4m-6 4v-4h12v4" />
                                    </svg>
                                </div>
                                <div>
                                    <div
                                        class="text-xl sm:text-2xl font-black text-white tracking-tight leading-none drop-shadow-xs"
                                    >
                                        3 Divisi
                                    </div>
                                    <div
                                        class="text-xs sm:text-sm font-medium text-white/90 mt-1 sm:mt-1.5 leading-tight"
                                    >
                                        Pilar Organisasi
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Baik Sekali Akreditasi Prodi -->
                            <div
                                class="stat-block flex items-center gap-3.5 sm:gap-4 lg:pl-6"
                            >
                                <div
                                    class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white shadow-md flex items-center justify-center shrink-0"
                                >
                                    <svg
                                        class="w-6 h-6 sm:w-7 sm:h-7 text-[#F95700]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <circle cx="12" cy="8" r="5" />
                                        <path
                                            d="M8.21 12.89L7 21l5-3 5 3-1.21-8.11"
                                        />
                                    </svg>
                                </div>
                                <div>
                                    <div
                                        class="text-xl sm:text-2xl font-black text-white tracking-tight leading-none drop-shadow-xs"
                                    >
                                        Baik Sekali
                                    </div>
                                    <div
                                        class="text-xs sm:text-sm font-medium text-white/90 mt-1 sm:mt-1.5 leading-tight"
                                    >
                                        Akreditasi Prodi
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Profile Organisasi (Sesuai Mockup Desain) -->
                <div
                    id="informasi"
                    class="rounded-3xl bg-[#090F24] border border-slate-800 p-6 sm:p-10 lg:p-12 shadow-2xl text-white section-scroll"
                >
                    <!-- Pill Badge Header -->
                    <div class="mb-6 sm:mb-8">
                        <span
                            class="inline-block px-4 py-1.5 rounded-full bg-white text-[#F95700] text-[11px] sm:text-xs font-black tracking-widest uppercase shadow-md"
                        >
                            PROFILE ORGANISASI
                        </span>
                    </div>

                    <!-- Dua Card Pimpinan: Ketua & Wakil Ketua (Sesuai Mockup Baru) -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- 1. Card Ketua Himpunan -->
                        <div
                            class="rounded-3xl border border-slate-700/60 bg-[#111C38]/80 p-5 sm:p-7 shadow-xl hover:border-slate-600 transition flex flex-col sm:flex-row items-center sm:items-stretch gap-5 sm:gap-6 group"
                        >
                            <!-- Foto Ketua -->
                            <div
                                class="w-36 sm:w-44 md:w-48 aspect-[3/4] rounded-2xl overflow-hidden shrink-0 shadow-lg border border-slate-700/50 bg-[#1a294e]"
                            >
                                <img
                                    src="/images/ketua-himpunan.png"
                                    alt="Foto Ketua Himpunan"
                                    class="w-full h-full object-cover object-top group-hover:scale-105 transition duration-300"
                                />
                            </div>

                            <!-- Info Teks Ketua -->
                            <div
                                class="flex flex-col justify-center text-center sm:text-left flex-1"
                            >
                                <!-- Badge KETUA HIMPUNAN -->
                                <div>
                                    <span
                                        class="inline-block px-3.5 py-1 rounded-full bg-[#F95700] text-slate-950 font-black text-[11px] sm:text-xs tracking-wider uppercase shadow-xs"
                                    >
                                        KETUA HIMPUNAN
                                    </span>
                                </div>

                                <!-- Nama Ketua -->
                                <h3
                                    class="text-xl sm:text-2xl lg:text-3xl font-black text-white tracking-tight leading-tight mt-3"
                                >
                                    Achmad Rizqi<br class="hidden sm:inline" />
                                    Adiyatma
                                </h3>

                                <!-- Subtitle / Organisasi -->
                                <p
                                    class="text-xs sm:text-sm text-slate-400 font-medium mt-2"
                                >
                                    Himpunan Mahasiswa Teknik Informatika
                                </p>
                            </div>
                        </div>

                        <!-- 2. Card Wakil Ketua Himpunan -->
                        <div
                            class="rounded-3xl border border-slate-700/60 bg-[#111C38]/80 p-5 sm:p-7 shadow-xl hover:border-slate-600 transition flex flex-col sm:flex-row items-center sm:items-stretch gap-5 sm:gap-6 group"
                        >
                            <!-- Foto Wakil Ketua -->
                            <div
                                class="w-36 sm:w-44 md:w-48 aspect-[3/4] rounded-2xl overflow-hidden shrink-0 shadow-lg border border-slate-700/50 bg-[#1a294e]"
                            >
                                <img
                                    src="/images/wakil-ketua-himpunan.png"
                                    alt="Foto Wakil Ketua"
                                    class="w-full h-full object-cover object-top group-hover:scale-105 transition duration-300"
                                />
                            </div>

                            <!-- Info Teks Wakil Ketua -->
                            <div
                                class="flex flex-col justify-center text-center sm:text-left flex-1"
                            >
                                <!-- Badge WAKIL KETUA -->
                                <div>
                                    <span
                                        class="inline-block px-3.5 py-1 rounded-full bg-[#F95700] text-slate-950 font-black text-[11px] sm:text-xs tracking-wider uppercase shadow-xs"
                                    >
                                        WAKIL KETUA
                                    </span>
                                </div>

                                <!-- Nama Wakil Ketua -->
                                <h3
                                    class="text-xl sm:text-2xl lg:text-3xl font-black text-white tracking-tight leading-tight mt-3"
                                >
                                    Amanda Aulia<br class="hidden sm:inline" />
                                    Pramudita
                                </h3>

                                <!-- Subtitle / Organisasi -->
                                <p
                                    class="text-xs sm:text-sm text-slate-400 font-medium mt-2"
                                >
                                    Himpunan Mahasiswa Teknik Informatika
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian VISI & MISI -->
                    <div
                        class="mt-8 sm:mt-10 grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8 items-start"
                    >
                        <!-- Kolom VISI (Kiri) -->
                        <div class="space-y-4">
                            <!-- Header Pill VISI -->
                            <div
                                class="inline-flex items-center gap-3 px-6 py-2.5 rounded-full bg-[#132247] border border-blue-400/30 text-white shadow-md"
                            >
                                <svg
                                    class="w-5 h-5 text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                    />
                                </svg>
                                <span
                                    class="text-base sm:text-lg font-black tracking-[0.25em] uppercase"
                                    >VISI</span
                                >
                            </div>

                            <!-- Box Isi VISI -->
                            <div
                                class="p-6 sm:p-8 rounded-3xl bg-[#111C38]/70 border border-slate-700/60 shadow-lg flex items-center justify-center min-h-[170px]"
                            >
                                <p
                                    class="text-center text-slate-100 text-xs sm:text-sm md:text-base leading-relaxed font-medium"
                                >
                                    Mewujudkan HIMATIF sebagai wadah mahasiswa
                                    informatika yang aktif berkembang, produktif
                                    berkarya, dan mampu memberikan dampak
                                    melalui pemanfaatan teknologi serta budaya
                                    organisasi yang kolaboratif.
                                </p>
                            </div>
                        </div>

                        <!-- Kolom MISI (Kanan) -->
                        <div class="space-y-4">
                            <!-- Header Pill MISI -->
                            <div
                                class="inline-flex items-center gap-3 px-6 py-2.5 rounded-full bg-[#132247] border border-blue-400/30 text-white shadow-md"
                            >
                                <svg
                                    class="w-5 h-5 text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                                    />
                                </svg>
                                <span
                                    class="text-base sm:text-lg font-black tracking-[0.25em] uppercase"
                                    >MISI</span
                                >
                            </div>

                            <!-- 3 Butir Poin MISI -->
                            <div class="space-y-3">
                                <div
                                    class="px-5 sm:px-6 py-3.5 sm:py-4 rounded-2xl sm:rounded-full bg-[#111C38]/70 border border-slate-700/60 shadow-md text-center text-slate-100 text-xs sm:text-[13px] font-medium leading-relaxed"
                                >
                                    Membangun budaya belajar, diskusi, dan
                                    pengembangan skill yang konsisten bagi
                                    mahasiswa teknik informatika.
                                </div>

                                <div
                                    class="px-5 sm:px-6 py-3.5 sm:py-4 rounded-2xl sm:rounded-full bg-[#111C38]/70 border border-slate-700/60 shadow-md text-center text-slate-100 text-xs sm:text-[13px] font-medium leading-relaxed"
                                >
                                    Mendorong mahasiswa teknik informatika untuk
                                    menghasilkan karya dan berpartisipasi dalam
                                    kompetisi sebagai sarana pengembangan
                                    kompetensi serta kontribusi nyata HIMATIF.
                                </div>

                                <div
                                    class="px-5 sm:px-6 py-3.5 sm:py-4 rounded-2xl sm:rounded-full bg-[#111C38]/70 border border-slate-700/60 shadow-md text-center text-slate-100 text-xs sm:text-[13px] font-medium leading-relaxed"
                                >
                                    Mengembangkan organisasi yang aktif,
                                    disiplin, dan informatif melalui pemanfaatan
                                    teknologi digital guna mendukung penyebaran
                                    informasi, publikasi prestasi, serta
                                    penguatan branding HIMATIF.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. AKTIVITAS - Program Kerja & Informasi Terkini (Tersinkronisasi dengan Halaman Informasi & Kegiatan) -->
                <div id="agenda" class="space-y-6 pt-4">
                    <!-- Section Header -->
                    <div
                        class="section-header flex flex-col md:flex-row md:items-end justify-between gap-4"
                    >
                        <div>
                            <span
                                class="text-xs sm:text-sm font-black tracking-widest text-[#F95700] uppercase"
                            >
                                AKTIVITAS
                            </span>
                            <h2
                                class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1"
                            >
                                Program Kerja &amp; Informasi Terkini
                            </h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <Link
                                :href="route('kegiatan.index')"
                                class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#F95700] hover:text-orange-700 transition group"
                            >
                                <span>Lihat Semua Agenda</span>
                                <span
                                    class="group-hover:translate-x-1 transition-transform"
                                    >→</span
                                >
                            </Link>
                            <Link
                                :href="route('informasi')"
                                class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-700 hover:text-[#F95700] transition group"
                            >
                                <span>Lihat Semua Informasi</span>
                                <span
                                    class="group-hover:translate-x-1 transition-transform"
                                    >→</span
                                >
                            </Link>
                        </div>
                    </div>

                    <!-- Filter Pills -->
                    <div
                        class="agenda-filter flex items-center gap-2 overflow-x-auto pb-1 select-none"
                    >
                        <button
                            v-for="option in activityFilterOptions"
                            :key="option.value"
                            type="button"
                            @click="activityFilter = option.value"
                            class="shrink-0 px-4 py-2 rounded-full text-xs font-bold transition-all duration-200"
                            :class="
                                activityFilter === option.value
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200/80'
                            "
                        >
                            {{ option.label }} ({{ option.count }})
                        </button>
                    </div>

                    <!-- 4 Cards Grid -->
                    <div
                        v-if="activities.length > 0"
                        class="agenda-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6"
                    >
                        <Link
                            v-for="item in activities"
                            :key="item.key"
                            :href="
                                item.type === 'kegiatan'
                                    ? route('kegiatan.show', item.id)
                                    : route('informasi.show', item.id)
                            "
                            class="agenda-card bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-orange-300 transition-all duration-300 overflow-hidden flex flex-col justify-between group cursor-pointer"
                        >
                            <div>
                                <!-- Image Thumbnail -->
                                <div class="p-3 pb-0">
                                    <div
                                        class="relative overflow-hidden rounded-xl aspect-[16/10] bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center"
                                    >
                                        <img
                                            v-if="
                                                item.image &&
                                                !brokenImages[item.key]
                                            "
                                            :src="item.image"
                                            :alt="item.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                            loading="lazy"
                                            @error="markImageBroken(item.key)"
                                        />
                                        <div
                                            v-else
                                            class="flex flex-col items-center justify-center text-center p-4 text-slate-300"
                                        >
                                            <span class="text-3xl mb-1">{{
                                                item.placeholderIcon
                                            }}</span>
                                            <span
                                                class="text-[11px] font-black tracking-wider uppercase text-slate-200"
                                            >
                                                {{ item.placeholderLabel }}
                                            </span>
                                            <span
                                                class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[190px]"
                                            >
                                                {{ item.placeholderSub }}
                                            </span>
                                        </div>

                                        <div class="absolute top-2.5 left-2.5">
                                            <span
                                                class="inline-block px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] shadow-sm uppercase tracking-wider"
                                                :class="item.badgeClass"
                                            >
                                                {{ item.badgeText }}
                                            </span>
                                        </div>
                                        <div class="absolute top-2.5 right-2.5">
                                            <span
                                                class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-900/80 text-white border border-white/20"
                                            >
                                                {{ item.typeLabel }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Content -->
                                <div class="p-4 sm:p-5 space-y-2">
                                    <div
                                        class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500"
                                    >
                                        <span>📅</span>
                                        <span class="truncate">
                                            {{ item.date }} · {{ item.meta }}
                                        </span>
                                    </div>
                                    <h3
                                        class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-[#F95700] transition line-clamp-2 leading-snug"
                                    >
                                        {{ item.title }}
                                    </h3>
                                    <p
                                        class="text-xs text-slate-500 line-clamp-2 leading-relaxed"
                                    >
                                        {{ item.desc }}
                                    </p>
                                </div>
                            </div>

                            <!-- Card Footer -->
                            <div
                                class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 flex items-center justify-between border-t border-slate-100"
                            >
                                <span
                                    class="text-xs font-bold text-[#F95700] group-hover:underline"
                                >
                                    {{ item.footerLabel }}
                                </span>
                                <span
                                    class="text-slate-400 group-hover:text-[#F95700] group-hover:translate-x-1 transition text-sm"
                                >
                                    →
                                </span>
                            </div>
                        </Link>
                    </div>

                    <!-- State Kosong -->
                    <div
                        v-else
                        class="text-center py-12 bg-white rounded-3xl border border-slate-200/80 p-8"
                    >
                        <div class="text-4xl mb-3">
                            {{
                                activityFilter === "informasi" ? "📰" : "📅"
                            }}
                        </div>
                        <h3 class="text-lg font-bold text-slate-800">
                            {{
                                activityFilter === "informasi"
                                    ? "Belum ada informasi yang diterbitkan"
                                    : activityFilter === "kegiatan"
                                      ? "Belum ada agenda kegiatan"
                                      : "Belum ada aktivitas maupun informasi terkini"
                            }}
                        </h3>
                        <p
                            class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto"
                        >
                            Data yang diterbitkan pada halaman Informasi maupun
                            Kegiatan akan muncul otomatis di sini.
                        </p>
                        <div
                            class="mt-4 flex flex-wrap items-center justify-center gap-2"
                        >
                            <button
                                v-if="activityFilter !== 'semua'"
                                type="button"
                                @click="activityFilter = 'semua'"
                                class="px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition"
                            >
                                Lihat Semua
                            </button>
                            <Link
                                v-if="canManageContent"
                                :href="
                                    activityFilter === 'informasi'
                                        ? route('admin.informasi.index')
                                        : route('admin.kegiatan.index')
                                "
                                class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition"
                            >
                                Kelola Konten di Admin →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- 5. FITUR YANG TERSEDIA (Layanan HIMATIF - Sesuai Mockup) -->
                <div id="layanan" class="pt-6 space-y-6 scroll-mt-24 section-scroll">
                    <div>
                        <span
                            class="text-xs sm:text-sm font-black tracking-widest text-[#F95700] uppercase"
                        >
                            FITUR YANG TERSEDIA
                        </span>
                        <h2
                            class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1"
                        >
                            Layanan HIMATIF
                        </h2>
                    </div>

                    <!-- 4 Kolom Grid untuk Layanan HIMATIF (Sesuai Mockup Referensi) -->
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" >
                        <div
                            v-for="service in himatifServices"
                            :key="service.title"
                            class="service-card bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-orange-300 transition-all duration-300 flex flex-col justify-between group"
                        >
                            <div>
                                <!-- Kotak Ikon Peach/Oranye -->
                                <div
                                    class="w-12 h-12 rounded-2xl bg-orange-100/70 border border-orange-200/50 flex items-center justify-center mb-5 group-hover:scale-110 transition duration-300"
                                >
                                    <!-- Icon 1: Manajemen Sekretariat (Isometric Box / Cube) -->
                                    <svg
                                        v-if="service.iconType === 'box'"
                                        class="w-6 h-6 text-[#F95700]"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                        />
                                    </svg>

                                    <!-- Icon 2: Dana Usaha (Shopping Bag) -->
                                    <svg
                                        v-else-if="service.iconType === 'bag'"
                                        class="w-6 h-6 text-[#F95700]"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                                        />
                                    </svg>

                                    <!-- Icon 3: Kompetisi & Prestasi (Sparkles) -->
                                    <svg
                                        v-else-if="
                                            service.iconType === 'sparkles'
                                        "
                                        class="w-6 h-6 text-[#F95700]"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"
                                        />
                                    </svg>

                                    <!-- Icon 4: Edukasi & Literasi (Open Book) -->
                                    <svg
                                        v-else-if="service.iconType === 'book'"
                                        class="w-6 h-6 text-[#F95700]"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"
                                        />
                                    </svg>
                                </div>

                                <!-- Kategori Tag Kecil Oranye -->
                                <span
                                    class="text-[11px] font-black tracking-wider text-[#F95700] uppercase block"
                                >
                                    {{ service.category }}
                                </span>

                                <!-- Judul Layanan -->
                                <h3
                                    class="text-base sm:text-lg font-black text-slate-900 group-hover:text-[#F95700] transition mt-1.5 leading-snug"
                                >
                                    {{ service.title }}
                                </h3>

                                <!-- Deskripsi Layanan -->
                                <p
                                    class="text-xs sm:text-[13px] text-slate-600 mt-2 leading-relaxed"
                                >
                                    {{ service.desc }}
                                </p>
                            </div>

                            <!-- Tombol / Tautan Aksi Bawah -->
                            <Link
                                :href="service.href"
                                class="mt-6 inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-900 group-hover:text-[#F95700] transition select-none"
                            >
                                <span>{{ service.btnText }}</span>
                                <span
                                    class="group-hover:translate-x-1 transition-transform"
                                    >→</span
                                >
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- 6. Galeri Dokumentasi (Bangga Menjadi Bagian Dari Kami - Auto Scroll 2 Detik & Manual Scroll) -->
                <div
                    id="galeri"
                    class="rounded-3xl bg-[#090F24] border border-slate-800 p-6 sm:p-10 shadow-2xl overflow-hidden relative"
                    @mouseenter="isHovering = true"
                    @mouseleave="isHovering = false"
                >
                    <!-- Header Judul & Tombol Kontrol Kanan Kiri -->
                    <div
                        class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6 sm:mb-8 text-center sm:text-left"
                    >
                        <div>
                            <span
                                class="text-xs font-bold tracking-widest text-[#F95700] uppercase block mb-1"
                            >
                                DOKUMENTASI HIMPUNAN
                            </span>
                            <h2
                                class="text-xl sm:text-2xl md:text-3xl font-black text-white tracking-[0.15em] sm:tracking-[0.25em] uppercase"
                            >
                                BANGGA MENJADI BAGIAN
                                <span class="text-[#F95700]">DARI KAMI</span>
                            </h2>
                        </div>

                        <!-- Tombol Navigasi Manual Kiri - Kanan -->
                        <div class="flex items-center gap-2.5">
                            <button
                                type="button"
                                @click="scrollPrev"
                                class="w-10 h-10 rounded-full bg-slate-800/90 hover:bg-[#F95700] text-white flex items-center justify-center border border-slate-700 hover:border-orange-500 shadow-md transition transform active:scale-95"
                                title="Foto Sebelumnya"
                            >
                                <svg
                                    class="w-5 h-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2.5"
                                        d="M15 19l-7-7 7-7"
                                    />
                                </svg>
                            </button>
                            <button
                                type="button"
                                @click="scrollNext"
                                class="w-10 h-10 rounded-full bg-slate-800/90 hover:bg-[#F95700] text-white flex items-center justify-center border border-slate-700 hover:border-orange-500 shadow-md transition transform active:scale-95"
                                title="Foto Selanjutnya"
                            >
                                <svg
                                    class="w-5 h-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2.5"
                                        d="M9 5l7 7-7 7"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Carousel Container (Scroll Kanan Kiri & Auto Scroll - Scrollbar Tersembunyi) -->
                    <div
                        ref="galleryContainer"
                        class="flex gap-4 sm:gap-6 overflow-x-auto scroll-smooth snap-x snap-mandatory py-2 pb-4 select-none cursor-grab active:cursor-grabbing no-scrollbar"
                        style="scrollbar-width: none; -ms-overflow-style: none"
                    >
                        <div
                            v-for="(photo, idx) in galleryPhotos"
                            :key="idx"
                            class="snap-start shrink-0 w-[280px] sm:w-[360px] md:w-[420px] aspect-[16/10] relative rounded-2xl overflow-hidden border border-slate-700/60 shadow-lg group bg-slate-900"
                        >
                            <img
                                :src="photo.src"
                                :alt="photo.alt"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                loading="lazy"
                            />
                            <!-- Gradient overlay -->
                            <div
                                class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent"
                            ></div>

                            <!-- Caption Teks di Bawah Foto -->
                            <div
                                class="absolute bottom-0 inset-x-0 p-4 transform translate-y-1 group-hover:translate-y-0 transition"
                            >
                                <span
                                    class="inline-block px-2.5 py-0.5 rounded-md bg-[#F95700]/90 text-white text-[10px] font-bold uppercase tracking-wider mb-1 shadow-xs"
                                >
                                    Dokumentasi
                                </span>
                                <h4
                                    class="text-xs sm:text-sm font-bold text-white tracking-tight line-clamp-1"
                                >
                                    {{ photo.title }}
                                </h4>
                            </div>
                        </div>
                    </div>

                    <!-- Dot Indicators -->
                    <div
                        class="flex items-center justify-center gap-2 mt-4 sm:mt-6"
                    >
                        <button
                            v-for="(_, idx) in galleryPhotos"
                            :key="'dot-' + idx"
                            @click="scrollToSlide(idx)"
                            class="h-2 rounded-full transition-all duration-300"
                            :class="
                                currentSlideIndex === idx
                                    ? 'w-8 bg-[#F95700]'
                                    : 'w-2 bg-slate-700 hover:bg-slate-500'
                            "
                            :title="'Slide ' + (idx + 1)"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Sembunyikan scrollbar visual namun tetap aktif berfungsi scroll / swipe */
.no-scrollbar::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}
.no-scrollbar {
    -ms-overflow-style: none !important;
    scrollbar-width: none !important;
}
</style>
