<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { resolveStorageUrl } from "@/utils/storageUrl";
import { comparePublicKegiatan } from "@/utils/homeFeed";
import { stripRichText } from "@/utils/formatifContent";

const props = defineProps({
    kegiatans: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    upcoming: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ status: null }) },
});

const page = usePage();
const canManageKegiatan = computed(() =>
    ["bph", "infokom"].includes(page.props.auth?.user?.role_slug),
);

const brokenImages = ref({});
const markImageBroken = (id) => {
    brokenImages.value = { ...brokenImages.value, [id]: true };
};

const statusFilter = ref(props.filters?.status || "semua");
const searchQuery = ref("");

const statusOptions = [
    { value: "semua", label: "Semua" },
    { value: "rencana", label: "Akan Datang" },
    { value: "berjalan", label: "Berlangsung" },
    { value: "selesai", label: "Selesai" },
];

const statusMeta = (status) =>
    ({
        rencana: {
            label: "Akan Datang",
            badgeClass: "bg-[#F95700] text-white font-bold",
        },
        berjalan: {
            label: "Berlangsung",
            badgeClass: "bg-emerald-600 text-white font-bold",
        },
        selesai: {
            label: "Selesai",
            badgeClass: "bg-white/95 text-slate-800 font-bold",
        },
    })[status] || {
        label: status || "Agenda",
        badgeClass: "bg-white/95 text-slate-800 font-bold",
    };

const formatDate = (date) =>
    date
        ? new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString(
              "id-ID",
              {
                  day: "numeric",
                  month: "long",
                  year: "numeric",
              },
          )
        : "Tanggal belum ditentukan";

const normalizeActivity = (item) => {
    const meta = statusMeta(item.status_kegiatan);
    const description = stripRichText(item.deskripsi_kegiatan);

    return {
        id: item.kegiatan_id,
        title: item.nama_kegiatan,
        desc: description || "Informasi detail agenda kegiatan HIMATIF POLINDRA.",
        status: item.status_kegiatan,
        badgeText: meta.label,
        badgeClass: meta.badgeClass,
        dateIso: item.tanggal_pelaksanaan
            ? String(item.tanggal_pelaksanaan).slice(0, 10)
            : "",
        date: formatDate(item.tanggal_pelaksanaan),
        image: resolveStorageUrl(item.gambar_kegiatan),
        placeholderIcon: item.status_kegiatan === "selesai" ? "🎓" : "📅",
        placeholderLabel:
            item.status_kegiatan === "selesai"
                ? "DOKUMENTASI ARSIP"
                : "AGENDA KEGIATAN",
        placeholderSub: meta.label,
    };
};

const activityList = computed(() =>
    [...(props.kegiatans?.data || [])]
        .sort(comparePublicKegiatan)
        .map(normalizeActivity),
);

const featuredActivity = computed(() => {
    if (!props.upcoming || props.upcoming.length === 0) {
        return null;
    }

    return normalizeActivity(props.upcoming[0]);
});

const filteredActivities = computed(() => {
    let result = activityList.value;

    if (statusFilter.value !== "semua") {
        result = result.filter((item) => item.status === statusFilter.value);
    }

    if (searchQuery.value.trim() !== "") {
        const query = searchQuery.value.toLowerCase();
        result = result.filter(
            (item) =>
                item.title.toLowerCase().includes(query) ||
                item.desc.toLowerCase().includes(query) ||
                item.badgeText.toLowerCase().includes(query),
        );
    }

    return result;
});
</script>

<template>
    <Head title="Agenda & Kegiatan - HIMATIF POLINDRA" />

    <AuthenticatedLayout>
        <div
            class="bg-gradient-to-b from-white via-slate-50 to-slate-100 min-h-screen pb-20"
        >
            <div
                class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-10 sm:space-y-12"
            >
                <!-- 1. Header Halaman -->
                <div
                    class="flex flex-col sm:flex-row sm:items-end justify-between gap-4"
                >
                    <div class="space-y-3">
                        <div
                            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#FFF2EB] border border-orange-200/70 shadow-xs"
                        >
                            <span class="text-xs">📅</span>
                            <span
                                class="text-[11px] sm:text-xs font-black text-[#F95700] tracking-wider uppercase"
                            >
                                AGENDA & PROGRAM KERJA HIMATIF
                            </span>
                        </div>

                        <h1
                            class="text-3xl sm:text-4xl lg:text-[46px] font-black text-slate-900 tracking-tight leading-[1.15]"
                        >
                            Agenda &amp;<br />
                            <span class="text-[#F95700]">Kegiatan HIMATIF</span>
                        </h1>

                        <p
                            class="text-xs sm:text-sm md:text-base text-slate-600 max-w-xl font-normal leading-relaxed"
                        >
                            Jadwal agenda, program kerja mendatang, serta arsip
                            dokumentasi kegiatan yang dikelola oleh HIMATIF POLINDRA.
                        </p>
                    </div>

                    <Link
                        v-if="canManageKegiatan"
                        :href="route('admin.kegiatan.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold shadow-sm transition self-start sm:self-end shrink-0"
                    >
                        <span>Kelola Kegiatan (Admin) →</span>
                    </Link>
                </div>

                <!-- 2. Featured Card (Ditampilkan bila ada agenda terdekat) -->
                <div
                    v-if="featuredActivity"
                    class="featured-card relative overflow-hidden rounded-3xl sm:rounded-[32px] p-6 sm:p-8 lg:p-10 text-white shadow-2xl shadow-orange-500/25"
                    style="background-color: #f95700"
                >
                    <div
                        class="featured-grid flex flex-col md:flex-row items-center justify-between gap-6 lg:gap-10 w-full"
                    >
                        <div
                            class="featured-content flex-1 w-full space-y-4 sm:space-y-5 text-left"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-white/15 border border-white/25 text-white"
                                >
                                    Agenda Terdekat
                                </span>
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#20222a] text-orange-300 border border-white/15"
                                >
                                    📅 {{ featuredActivity.date }}
                                </span>
                            </div>

                            <h2
                                class="text-2xl sm:text-3xl lg:text-[34px] font-black text-white tracking-tight leading-snug"
                            >
                                {{ featuredActivity.title }}
                            </h2>

                            <p
                                class="text-xs sm:text-[13px] text-white/95 leading-relaxed font-normal max-w-xl line-clamp-3"
                            >
                                {{ featuredActivity.desc }}
                            </p>

                            <div
                                class="flex flex-row flex-wrap items-center gap-3 pt-1"
                            >
                                <Link
                                    :href="
                                        route(
                                            'kegiatan.show',
                                            featuredActivity.id,
                                        )
                                    "
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-xs sm:text-sm shadow-md transition transform active:scale-95 select-none"
                                    style="
                                        background-color: #20222a;
                                        color: #ffffff;
                                    "
                                >
                                    <span>Lihat Detail Kegiatan</span>
                                    <span>→</span>
                                </Link>
                            </div>
                        </div>

                        <div
                            class="featured-poster shrink-0 flex justify-center items-center w-full md:w-auto"
                        >
                            <div
                                class="w-full max-w-[260px] sm:max-w-[280px] md:max-w-[270px] lg:max-w-[290px] rounded-3xl p-3.5 sm:p-4 text-white shadow-2xl shadow-black/30 border border-white/20 transition-all duration-300 hover:border-orange-300/40 group relative overflow-hidden"
                                style="background-color: #1f222a"
                            >
                                <div
                                    class="flex items-center justify-between pb-2 px-0.5 border-b border-white/10 text-[10px] sm:text-[11px] font-bold"
                                >
                                    <span
                                        class="text-orange-400 font-black uppercase tracking-wider"
                                    >
                                        {{ featuredActivity.badgeText }}
                                    </span>
                                    <span class="text-slate-400 font-mono">
                                        HIMATIF
                                    </span>
                                </div>

                                <div
                                    class="relative overflow-hidden rounded-2xl aspect-[16/10] bg-[#0f1015] flex items-center justify-center mt-2.5 border border-white/10 group-hover:border-white/20 transition"
                                >
                                    <img
                                        v-if="
                                            featuredActivity.image &&
                                            !brokenImages[
                                                `featured-${featuredActivity.id}`
                                            ]
                                        "
                                        :src="featuredActivity.image"
                                        :alt="featuredActivity.title"
                                        class="w-full h-full object-cover relative z-10 group-hover:scale-105 transition-transform duration-500"
                                        loading="lazy"
                                        @error="
                                            markImageBroken(
                                                `featured-${featuredActivity.id}`,
                                            )
                                        "
                                    />
                                    <div
                                        v-else
                                        class="flex flex-col items-center justify-center text-center p-4 text-slate-300"
                                    >
                                        <span class="text-3xl mb-1">{{
                                            featuredActivity.placeholderIcon
                                        }}</span>
                                        <span
                                            class="text-[11px] font-black tracking-wider uppercase text-slate-200"
                                        >
                                            {{
                                                featuredActivity.placeholderLabel
                                            }}
                                        </span>
                                    </div>
                                </div>

                                <div
                                    class="pt-2.5 px-0.5 flex items-center justify-between text-[11px]"
                                >
                                    <span
                                        class="text-slate-300 font-medium truncate max-w-[160px]"
                                    >
                                        {{ featuredActivity.date }}
                                    </span>
                                    <span
                                        class="text-[10px] font-black tracking-wide text-orange-300 bg-orange-500/20 px-2 py-0.5 rounded-md border border-orange-500/30"
                                    >
                                        Agenda
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Koleksi Agenda: Filter & Pencarian -->
                <div class="space-y-6">
                    <div
                        class="flex flex-col md:flex-row md:items-end justify-between gap-4"
                    >
                        <div>
                            <span
                                class="text-xs font-bold tracking-widest text-[#F95700] uppercase block mb-1"
                            >
                                KOLEKSI AGENDA
                            </span>
                            <h2
                                class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight"
                            >
                                Eksplorasi Agenda &amp; Kegiatan
                            </h2>
                        </div>

                        <!-- Kotak Pencarian -->
                        <div class="w-full md:w-80 relative">
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Cari nama atau deskripsi kegiatan..."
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
                    </div>

                    <!-- Filter Status Pills -->
                    <div
                        class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none select-none"
                    >
                        <button
                            v-for="option in statusOptions"
                            :key="option.value"
                            type="button"
                            @click="statusFilter = option.value"
                            class="shrink-0 px-4 py-2 rounded-full text-xs font-bold transition-all duration-200"
                            :class="
                                statusFilter === option.value
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200/80'
                            "
                        >
                            {{ option.label }}
                        </button>
                    </div>

                    <!-- 4. Grid Kartu Kegiatan (4 Kolom Responsive Seperti Halaman Informasi) -->
                    <div
                        v-if="filteredActivities.length > 0"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6"
                    >
                        <Link
                            v-for="item in filteredActivities"
                            :key="item.id"
                            :href="route('kegiatan.show', item.id)"
                            class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-orange-300 transition-all duration-300 overflow-hidden flex flex-col justify-between group cursor-pointer"
                        >
                            <div>
                                <!-- Thumbnail Gambar dengan Badge Status -->
                                <div class="p-3 pb-0">
                                    <div
                                        class="relative overflow-hidden rounded-xl aspect-[16/10] bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center"
                                    >
                                        <img
                                            v-if="
                                                item.image &&
                                                !brokenImages[item.id]
                                            "
                                            :src="item.image"
                                            :alt="`Foto ${item.title}`"
                                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                            loading="lazy"
                                            @error="markImageBroken(item.id)"
                                        />
                                        <!-- Placeholder Elegan Jika Foto Belum Ada -->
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

                                        <!-- Badge Status di Atas Gambar -->
                                        <div class="absolute top-2.5 left-2.5">
                                            <span
                                                class="inline-block px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] shadow-sm uppercase tracking-wider"
                                                :class="item.badgeClass"
                                            >
                                                {{ item.badgeText }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Konten Teks -->
                                <div class="p-4 sm:p-5 space-y-2">
                                    <div
                                        class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500"
                                    >
                                        <span>📅</span>
                                        <time
                                            :datetime="item.dateIso"
                                            class="truncate"
                                        >
                                            {{ item.date }}
                                        </time>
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

                            <!-- Footer Kartu -->
                            <div
                                class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 flex items-center justify-between border-t border-slate-100"
                            >
                                <span
                                    class="text-xs font-bold text-[#F95700] group-hover:text-orange-700 transition group-hover:underline"
                                >
                                    Lihat Selengkapnya
                                </span>
                                <span
                                    class="text-slate-400 group-hover:text-[#F95700] group-hover:translate-x-1 transition text-sm"
                                >
                                    →
                                </span>
                            </div>
                        </Link>
                    </div>

                    <!-- State Kosong jika Belum Ada Kegiatan / Pencarian Tidak Cocok -->
                    <div
                        v-else
                        class="text-center py-16 bg-white rounded-3xl border border-slate-200/80 p-8"
                    >
                        <div class="text-4xl mb-3">
                            {{ activityList.length === 0 ? "📅" : "🔍" }}
                        </div>
                        <h3 class="text-lg font-bold text-slate-800">
                            {{
                                activityList.length === 0
                                    ? "Belum ada agenda kegiatan"
                                    : "Tidak ada kegiatan yang sesuai"
                            }}
                        </h3>
                        <p
                            class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto"
                        >
                            {{
                                activityList.length === 0
                                    ? "Agenda kegiatan yang ditambahkan oleh pengurus Infokom akan tampil di halaman ini."
                                    : "Coba gunakan kata kunci lain atau pilih filter \"Semua\" untuk melihat seluruh agenda."
                            }}
                        </p>
                        <div
                            class="mt-4 flex flex-wrap items-center justify-center gap-2"
                        >
                            <button
                                v-if="activityList.length > 0"
                                type="button"
                                @click="
                                    statusFilter = 'semua';
                                    searchQuery = '';
                                "
                                class="px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition"
                            >
                                Reset Filter
                            </button>
                            <Link
                                v-if="canManageKegiatan"
                                :href="route('admin.kegiatan.index')"
                                class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition"
                            >
                                Tambah Kegiatan di Admin →
                            </Link>
                        </div>
                    </div>

                    <!-- 5. Pagination Bar -->
                    <nav
                        v-if="kegiatans.links && kegiatans.links.length > 3"
                        class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 pt-6 select-none"
                        aria-label="Halaman kegiatan"
                    >
                        <template
                            v-for="(link, index) in kegiatans.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow-xs"
                                :class="
                                    link.active
                                        ? 'bg-[#F95700] text-white border border-[#F95700]'
                                        : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'
                                "
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-400 border border-slate-200 bg-white"
                                v-html="link.label"
                            />
                        </template>
                    </nav>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.featured-card {
    background-color: #f95700;
}

@media (min-width: 768px) {
    .featured-grid {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 2rem !important;
    }
    .featured-content {
        flex: 1 1 0% !important;
        min-width: 0 !important;
    }
    .featured-poster {
        width: 270px !important;
        flex-shrink: 0 !important;
    }
}

@media (min-width: 1024px) {
    .featured-grid {
        gap: 2.5rem !important;
    }
    .featured-poster {
        width: 290px !important;
    }
}
</style>
