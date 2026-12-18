<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { sanitizeRichText } from "@/Components/Admin/sanitizeRichText";
import { stripRichText } from "@/utils/formatifContent";
import { resolveStorageUrl } from "@/utils/storageUrl";

const statusMeta = (status) =>
    ({
        rencana: {
            label: "Akan Datang",
            badgeClass: "bg-[#F95700] text-white",
        },
        berjalan: {
            label: "Berlangsung",
            badgeClass: "bg-emerald-600 text-white",
        },
        selesai: {
            label: "Selesai Terlaksana",
            badgeClass: "bg-slate-800 text-white",
        },
    }[status] || {
        label: status || "Agenda",
        badgeClass: "bg-[#F95700] text-white",
    });

const props = defineProps({
    id: {
        type: [Number, String],
        default: 1,
    },
    kegiatan: {
        type: Object,
        default: null,
    },
    relatedKegiatans: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const canManageKegiatan = computed(() =>
    ["bph", "infokom"].includes(page.props.auth?.user?.role_slug),
);

const imageBroken = ref(false);

const formatDate = (date) => {
    if (!date) {
        return "Tanggal belum ditentukan";
    }

    const raw = String(date).trim();
    const parsed = raw.includes("T")
        ? new Date(raw)
        : new Date(`${raw.slice(0, 10)}T00:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return "Tanggal belum ditentukan";
    }

    return parsed.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

const statusMeta = (status) =>
    ({
        rencana: {
            label: "Akan Datang",
            badgeClass: "bg-[#F95700] text-white",
        },
        berjalan: {
            label: "Berlangsung",
            badgeClass: "bg-emerald-600 text-white",
        },
        selesai: {
            label: "Selesai Terlaksana",
            badgeClass: "bg-slate-800 text-white",
        },
    })[status] || {
        label: status || "Agenda",
        badgeClass: "bg-[#F95700] text-white",
    };

const currentKegiatan = computed(() => {
    const record = props.kegiatan || {};
    const statusInfo = statusMeta(record.status_kegiatan);
    const plainDesc = stripRichText(record.deskripsi_kegiatan);

    // Extract registration links from tautan
    const tautanArray = Array.isArray(record.tautan) ? record.tautan : [];
    const registrationLinks = tautanArray
        .filter((t) => t.jenis === "gform")
        .map((t) => ({
            label: t.label || "Formulir Pendaftaran",
            url: t.url,
        }));
    // Fallback to tautan_pendaftaran if no gform links
    if (registrationLinks.length === 0 && record.tautan_pendaftaran) {
        registrationLinks.push({
            label: "Formulir Pendaftaran",
            url: record.tautan_pendaftaran,
        });
    }

    // Extract documentation links from tautan
    const documentationLinks = tautanArray
        .filter((t) => t.jenis === "gdrive")
        .map((t) => ({
            type: "drive",
            title: t.label || "Google Drive",
            desc: "Tautan dokumentasi resmi kegiatan.",
            url: t.url,
            icon: "📷",
            badge: "Google Drive",
            badgeClass: "bg-blue-50 text-blue-700 border-blue-200",
        }));
    if (documentationLinks.length === 0 && record.tautan_dokumentasi) {
        documentationLinks.push({
            type: "drive",
            title: record.judul_dokumentasi || "Google Drive: Dokumentasi Foto Kegiatan",
            desc: record.deskripsi_dokumentasi || "Tautan dokumentasi resmi kegiatan.",
            url: record.tautan_dokumentasi,
            icon: "📷",
            badge: "Google Drive",
            badgeClass: "bg-blue-50 text-blue-700 border-blue-200",
        });
    }

    return {
        id: record.kegiatan_id || props.id,
        title: record.nama_kegiatan || "Detail Kegiatan HIMATIF",
        category: record.kategori || "Kegiatan HIMATIF",
        status: record.status_kegiatan || "rencana",
        statusLabel: statusInfo.label,
        statusBadgeClass: statusInfo.badgeClass,
        date: formatDate(record.tanggal_pelaksanaan),
        time: record.waktu_pelaksanaan || "08:00 - Selesai WIB",
        location: record.lokasi_kegiatan || "Kampus POLINDRA",
        target: record.target_sasaran || "Mahasiswa Teknik Informatika",
        registrationUrl: record.tautan_pendaftaran || null,
        registrationLinks: registrationLinks,
        documentationLinks: documentationLinks,
        image: resolveStorageUrl(record.gambar_kegiatan),
        placeholderIcon: record.status_kegiatan === "selesai" ? "🎓" : "📋",
        placeholderLabel:
            record.status_kegiatan === "selesai"
                ? "DOKUMENTASI ARSIP"
                : "POSTER KEGIATAN",
        placeholderSub: record.nama_kegiatan || "Kegiatan HIMATIF",
        desc: plainDesc || "Deskripsi kegiatan belum tersedia.",
        descriptionHtml: sanitizeRichText(
            record.deskripsi_kegiatan || "Deskripsi kegiatan belum tersedia.",
        ),
        pic: record.pic || "Panitia HIMATIF",
        organizer: "Pengurus HIMATIF POLINDRA",
        highlights: [
            "Wadah pengembangan kompetensi dan kepemimpinan mahasiswa",
            "E-Sertifikat dan dokumentasi resmi kegiatan",
        ],
    };
});

const otherActivities = computed(() => props.relatedKegiatans.map((event) => ({
    id: event.kegiatan_id,
    title: event.nama_kegiatan,
    date: formatDate(event.tanggal_pelaksanaan),
    status: event.status_kegiatan === "selesai" ? "Selesai" : event.status_kegiatan === "berjalan" ? "Berlangsung" : "Rencana",
})));

// State Salin Tautan
const isCopied = ref(false);
const copyCurrentUrl = () => {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(window.location.href);
        isCopied.value = true;
        setTimeout(() => {
            isCopied.value = false;
        }, 2500);
    }
};

// Share ke WhatsApp
const shareToWhatsApp = () => {
    const title = encodeURIComponent(currentKegiatan.value.title);
    const url = encodeURIComponent(window.location.href);
    window.open(
        `https://api.whatsapp.com/send?text=${title}%20-%20${url}`,
        "_blank",
    );
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`${currentKegiatan.title} - HIMATIF POLINDRA`" />
        <div
            class="bg-gradient-to-b from-white via-slate-50 to-slate-100 min-h-screen pb-24"
        >
            <!-- Container Utama -->
            <div
                class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-8"
            >
                <!-- 1. Breadcrumb & Tombol Kembali -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 select-none"
                >
                    <nav
                        class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 font-medium"
                    >
                        <Link
                            :href="route('beranda')"
                            class="hover:text-orange-600 transition"
                            >Beranda</Link
                        >
                        <span>/</span>
                        <Link
                            :href="route('kegiatan.index')"
                            class="hover:text-orange-600 transition"
                            >Kegiatan</Link
                        >
                        <span>/</span>
                        <span
                            class="text-slate-800 font-semibold truncate max-w-[200px] sm:max-w-xs"
                        >
                            {{ currentKegiatan.title }}
                        </span>
                    </nav>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="canManageKegiatan"
                            :href="route('admin.kegiatan.index', { edit: currentKegiatan.id })"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition"
                        >
                            <span>Edit di Admin →</span>
                        </Link>
                        <Link
                            :href="route('kegiatan.index')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:text-orange-600 hover:border-orange-300 shadow-xs transition"
                        >
                            <span>←</span>
                            <span>Kembali ke Semua Kegiatan</span>
                        </Link>
                    </div>
                </div>

                <!-- 2. Header Kegiatan -->
                <header class="space-y-4 text-left">
                    <!-- Badges -->
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="px-3.5 py-1.5 rounded-full text-xs font-black uppercase tracking-wider shadow-xs"
                            :class="
                                currentKegiatan.status !== 'selesai'
                                    ? 'bg-[#F95700] text-white'
                                    : 'bg-emerald-600 text-white'
                            "
                        >
                            {{ currentKegiatan.statusLabel }}
                        </span>
                        <span
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-900 text-white border border-slate-800"
                        >
                            {{ currentKegiatan.category }}
                        </span>
                    </div>

                    <!-- Judul Besar Program Kerja -->
                    <h1
                        class="text-2xl sm:text-4xl lg:text-[40px] font-black text-slate-900 tracking-tight leading-[1.2]"
                    >
                        {{ currentKegiatan.title }}
                    </h1>

                    <!-- Ringkasan Info Cepat (Tanggal, Waktu, Lokasi, Sasaran) -->
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 pb-2 text-xs font-semibold text-slate-700"
                    >
                        <div
                            class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/90 shadow-2xs"
                        >
                            <span class="text-lg">📅</span>
                            <div>
                                <div
                                    class="text-[10px] text-slate-400 uppercase tracking-wider"
                                >
                                    Tanggal Acara
                                </div>
                                <div class="font-bold text-slate-800">
                                    {{ currentKegiatan.date }}
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/90 shadow-2xs"
                        >
                            <span class="text-lg">⏰</span>
                            <div>
                                <div
                                    class="text-[10px] text-slate-400 uppercase tracking-wider"
                                >
                                    Waktu Pelaksanaan
                                </div>
                                <div class="font-bold text-slate-800">
                                    {{ currentKegiatan.time }}
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/90 shadow-2xs"
                        >
                            <span class="text-lg">📍</span>
                            <div class="truncate">
                                <div
                                    class="text-[10px] text-slate-400 uppercase tracking-wider"
                                >
                                    Lokasi Kegiatan
                                </div>
                                <div
                                    class="font-bold text-slate-800 truncate"
                                    :title="currentKegiatan.location"
                                >
                                    {{ currentKegiatan.location }}
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/90 shadow-2xs"
                        >
                            <span class="text-lg">🎯</span>
                            <div class="truncate">
                                <div
                                    class="text-[10px] text-slate-400 uppercase tracking-wider"
                                >
                                    Target Sasaran
                                </div>
                                <div
                                    class="font-bold text-slate-800 truncate"
                                    :title="currentKegiatan.target"
                                >
                                    {{ currentKegiatan.target }}
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- 3. Featured Image / Placeholder Banner (Ukuran Penuh) -->
                <div
                    class="rounded-3xl overflow-hidden shadow-xl border border-slate-200/90 bg-gradient-to-br from-slate-800 to-slate-900"
                >
                    <div
                        class="relative aspect-[16/8] sm:aspect-[21/9] w-full flex items-center justify-center text-slate-300"
                    >
                        <img
                            v-if="currentKegiatan.image && !imageBroken"
                            :src="currentKegiatan.image"
                            :alt="currentKegiatan.title"
                            class="w-full h-full object-cover"
                            @error="imageBroken = true"
                        />
                        <div
                            v-else
                            class="flex flex-col items-center justify-center text-center p-8"
                        >
                            <span class="text-6xl mb-2">{{
                                currentKegiatan.placeholderIcon || "📋"
                            }}</span>
                            <span
                                class="text-base sm:text-lg font-black tracking-wider uppercase text-white"
                            >
                                {{
                                    currentKegiatan.placeholderLabel ||
                                    "DOKUMENTASI ARSIP"
                                }}
                            </span>
                            <span
                                class="text-xs sm:text-sm text-slate-400 mt-1 max-w-md"
                            >
                                {{
                                    currentKegiatan.placeholderSub ||
                                    currentKegiatan.title
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 4. Konten Utama Kegiatan (2 Kolom di Desktop) -->
                <div
                    class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 text-left pt-2"
                >
                    <!-- Kolom Kiri: Ulasan, Link Dokumentasi, Manfaat -->
                    <main class="lg:col-span-8 space-y-6">
                        <!-- Box Ringkasan Acara -->
                        <div
                            class="p-5 sm:p-6 rounded-3xl bg-orange-50/80 border border-orange-200/60 text-slate-800 space-y-2"
                        >
                            <div
                                class="text-xs font-black uppercase tracking-wider text-orange-600"
                            >
                                Tentang Program Kerja
                            </div>
                            <div class="activity-rich-content text-xs sm:text-sm leading-relaxed text-slate-700" v-html="currentKegiatan.descriptionHtml"></div>
                        </div>

                        <!-- Kondisi Dokumentasi Google Drive -->
                        <div
                            v-if="currentKegiatan.documentationLinks.length > 0"
                            class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-4"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <div>
                                    <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <svg class="w-5 h-5 text-blue-600 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM19 18H6c-2.21 0-4-1.79-4-4 0-2.05 1.53-3.76 3.56-3.97l1.07-.11.5-.95C8.08 7.14 9.94 6 12 6c2.62 0 4.88 1.86 5.39 4.43l.3 1.5 1.53.11c1.56.1 2.78 1.41 2.78 2.96 0 1.65-1.35 3-3 3z" />
                                        </svg>
                                        <span>Dokumentasi Kegiatan (Google Drive)</span>
                                    </h3>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Akses galeri foto dokumentasi resmi kegiatan
                                        melalui tautan Google Drive.
                                    </p>
                                </div>
                                <span
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 flex items-center gap-1.5"
                                >
                                    <span
                                        class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"
                                    ></span>
                                    Google Drive
                                </span>
                            </div>

                            <!-- Tautan Dokumentasi Google Drive -->
                            <div class="space-y-3">
                                <a
                                    v-for="(
                                        link, idx
                                    ) in currentKegiatan.documentationLinks"
                                    :key="idx"
                                    :href="link.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center justify-between p-3.5 sm:p-4 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-blue-400 hover:bg-blue-50/20 transition group"
                                >
                                    <div
                                        class="flex items-center gap-3.5 min-w-0"
                                    >
                                        <div
                                            class="w-10 h-10 rounded-xl bg-white border border-slate-200 shadow-2xs flex items-center justify-center text-xl shrink-0 group-hover:scale-105 group-hover:border-blue-300 transition"
                                        >
                                            {{ link.icon }}
                                        </div>
                                        <div class="min-w-0">
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <span
                                                    class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-blue-600 transition truncate"
                                                >
                                                    {{ link.title }}
                                                </span>
                                                <span
                                                    class="text-[10px] font-bold px-2 py-0.5 rounded-md border shrink-0 bg-blue-50 text-blue-700 border-blue-200 hidden sm:inline-block"
                                                >
                                                    {{ link.badge }}
                                                </span>
                                            </div>
                                            <p
                                                class="text-[11px] text-slate-500 truncate mt-0.5"
                                            >
                                                {{ link.desc }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="shrink-0 ml-3">
                                        <span
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 group-hover:bg-blue-600 group-hover:text-white group-hover:border-transparent transition shadow-2xs"
                                        >
                                            <span>Buka Drive</span>
                                            <span class="text-xs">↗</span>
                                        </span>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- Empty State: Tidak ada tautan dokumentasi -->
                        <div
                            v-else
                            class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs text-center"
                        >
                            <span class="text-3xl mb-2 block">📂</span>
                            <p class="text-slate-500 text-sm">
                                Belum ada tautan dokumentasi Google Drive untuk kegiatan ini.
                            </p>
                        </div>

                        <!-- Poin Utama & Manfaat Kegiatan -->
                        <div
                            class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-3"
                        >
                            <h3
                                class="text-base font-black text-slate-900 flex items-center gap-2"
                            >
                                <span>🌟</span>
                                <span>Manfaat & Target Luaran Program</span>
                            </h3>
                            <ul
                                class="space-y-2.5 text-xs sm:text-sm text-slate-600"
                            >
                                <li
                                    v-for="(
                                        hl, idx
                                    ) in currentKegiatan.highlights || [
                                        'Meningkatkan pemahaman praktis di bidang teknologi',
                                        'Mendapatkan e-sertifikat resmi HIMATIF POLINDRA',
                                        'Membangun jejaring kolaborasi profesional',
                                    ]"
                                    :key="idx"
                                    class="flex items-start gap-2.5"
                                >
                                    <span
                                        class="text-emerald-500 font-bold text-base leading-none"
                                        >✓</span
                                    >
                                    <span>{{ hl }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Bagikan Kegiatan -->
                        <div
                            class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-4"
                        >
                            <div>
                                <div class="text-xs font-bold text-slate-800">
                                    Bagikan Program Kerja Ini
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Ajak rekan dan mahasiswa lain untuk ikut
                                    berpartisipasi
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="copyCurrentUrl"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-slate-400 transition shadow-2xs"
                                >
                                    <span>{{ isCopied ? "✓" : "🔗" }}</span>
                                    <span>{{
                                        isCopied ? "Tersalin!" : "Salin Link"
                                    }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="shareToWhatsApp"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-2xs"
                                >
                                    <span>💬</span>
                                    <span>WhatsApp</span>
                                </button>
                            </div>
                        </div>
                    </main>

                    <!-- Kolom Kanan: Narahubung & Kegiatan Lainnya -->
                    <aside class="lg:col-span-4 space-y-6">
                        <!-- Registrasi (Multiple Tautan Pendaftaran) -->
                        <div
                            v-if="currentKegiatan.registrationLinks.length > 0"
                            class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-md space-y-3"
                        >
                            <span
                                class="text-[10px] font-black uppercase tracking-wider text-slate-400"
                                >Tautan Pendaftaran</span
                            >
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Ikuti kegiatan ini dengan mengisi tautan formulir
                                pendaftaran resmi di bawah ini.
                            </p>
                            <div class="space-y-2">
                                <a
                                    v-for="(
                                        link, idx
                                    ) in currentKegiatan.registrationLinks"
                                    :key="idx"
                                    :href="link.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="w-full py-3 px-4 rounded-2xl bg-[#F95700] hover:bg-orange-600 text-white font-semibold text-xs sm:text-sm transition shadow-md text-center block"
                                >
                                    {{ link.label }} ↗
                                </a>
                            </div>
                        </div>

                        <!-- Card Narahubung / PIC Panitia -->
                        <div
                            class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-3"
                        >
                            <h4
                                class="text-xs font-black uppercase tracking-wider text-slate-500"
                            >
                                Narahubung & Penyelenggara
                            </h4>

                            <div class="space-y-2 text-xs">
                                <div>
                                    <span
                                        class="text-slate-400 block text-[11px]"
                                        >Penyelenggara:</span
                                    >
                                    <span class="font-bold text-slate-800">{{
                                        currentKegiatan.organizer ||
                                        "HIMATIF POLINDRA"
                                    }}</span>
                                </div>
                                <div>
                                    <span
                                        class="text-slate-400 block text-[11px]"
                                        >Kontak PIC / Panitia:</span
                                    >
                                    <span class="font-bold text-orange-600">{{
                                        currentKegiatan.pic
                                    }}</span>
                                </div>
                                <div>
                                    <span
                                        class="text-slate-400 block text-[11px]"
                                        >Sekretariat:</span
                                    >
                                    <span class="font-medium text-slate-600"
                                        >Kampus 1 Politeknik Negeri Indramayu,
                                        Jl. Lohbener Lama No. 08, Legok,
                                        Lohbener, Indramayu, Jawa Barat
                                        45252</span
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Kegiatan Lainnya -->
                        <div
                            v-if="otherActivities.length"
                            class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-4"
                        >
                            <h4
                                class="text-xs font-black uppercase tracking-wider text-slate-500"
                            >
                                Program Kerja Lainnya
                            </h4>

                            <div class="space-y-3">
                                <Link
                                    v-for="act in otherActivities"
                                    :key="act.id"
                                    :href="route('kegiatan.show', act.id)"
                                    class="group block p-2.5 rounded-2xl hover:bg-slate-50 transition border border-transparent hover:border-slate-200"
                                >
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-12 h-12 rounded-xl bg-slate-800 flex items-center justify-center text-lg shrink-0 text-white"
                                        >
                                            📅
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div
                                                class="text-[10px] font-bold text-orange-600 truncate"
                                            >
                                                {{ act.status }}
                                            </div>
                                            <div
                                                class="text-xs font-bold text-slate-900 group-hover:text-orange-600 transition truncate"
                                            >
                                                {{ act.title }}
                                            </div>
                                            <div
                                                class="text-[10px] text-slate-400"
                                            >
                                                {{ act.date }}
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.activity-rich-content :deep(p) {
    margin: 0 0 0.75rem;
}

.activity-rich-content :deep(ul),
.activity-rich-content :deep(ol) {
    margin: 0 0 0.75rem;
    padding-inline-start: 1.5rem;
}

.activity-rich-content :deep(ul) {
    list-style: disc;
}

.activity-rich-content :deep(ol) {
    list-style: decimal;
}

.activity-rich-content :deep(a) {
    color: #c2410c;
    text-decoration: underline;
}

.activity-rich-content :deep(blockquote) {
    border-left: 3px solid #f97316;
    color: #475569;
    padding-left: 0.75rem;
}
</style>
