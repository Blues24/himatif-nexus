<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { resolveStorageUrl } from "@/utils/storageUrl";
import { stripRichText } from "@/utils/formatifContent";

const props = defineProps({
    articles: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
    mainBanner: { type: Object, default: null },
});

const page = usePage();
const canManageInformasi = computed(() =>
    ["bph", "infokom"].includes(page.props.auth?.user?.role_slug),
);

const brokenImages = ref({});
const markImageBroken = (id) => {
    brokenImages.value = { ...brokenImages.value, [id]: true };
};

// State Kategori & Pencarian
const activeCategory = ref("Semua");
const searchQuery = ref("");

const formatDate = (date) => date
    ? new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : 'Tanggal belum tersedia';

const articleList = computed(() => {
    if (!props.articles?.data || props.articles.data.length === 0) {
        return [];
    }

    return props.articles.data.map((item) => {
        const plainText = stripRichText(item.text_konten);
        const snippet = plainText.length > 160 ? `${plainText.slice(0, 160)}...` : (plainText || 'Baca artikel selengkapnya.');
        const category = item.kategori || 'Formatif';

        return {
            id: item.formatif_id,
            title: item.judul,
            desc: snippet,
            category,
            badgeText: category,
            badgeClass: 'bg-white/95 text-slate-800 font-bold',
            date: formatDate(item.created_at),
            author: item.user?.nama || 'Divisi Infokom',
            image: resolveStorageUrl(item.thumbnail_path),
            placeholderIcon: '📰',
            placeholderLabel: 'DOKUMENTASI WARTA',
            placeholderSub: category,
            actionText: 'Lihat Selengkapnya',
            actionClass: 'text-[#F95700] hover:text-orange-700',
        };
    });
});

const categories = computed(() => {
    const unique = [...new Set(articleList.value.map((item) => item.category))];
    return ["Semua", ...unique];
});

// Filter data berdasarkan kategori aktif dan kata kunci pencarian
const filteredArticles = computed(() => {
    let result = articleList.value;

    if (activeCategory.value !== "Semua") {
        result = result.filter(
            (item) => item.category === activeCategory.value,
        );
    }

    if (searchQuery.value.trim() !== "") {
        const query = searchQuery.value.toLowerCase();
        result = result.filter(
            (item) =>
                item.title.toLowerCase().includes(query) ||
                item.desc.toLowerCase().includes(query) ||
                item.category.toLowerCase().includes(query),
        );
    }

    return result;
});
</script>

<template>
    <Head title="Pusat Informasi & Pengetahuan IT - HIMATIF POLINDRA" />

    <AuthenticatedLayout>
        <div
            class="bg-gradient-to-b from-white via-slate-50 to-slate-100 min-h-screen pb-20"
        >
            <!-- Container Utama -->
            <div
                class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-10 sm:space-y-12"
            >
                <!-- 1. Header Halaman -->
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="space-y-3">
                        <!-- Pill Badge -->
                        <div
                            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#FFF2EB] border border-orange-200/70 shadow-xs"
                        >
                            <span class="text-xs">📢</span>
                            <span
                                class="text-[11px] sm:text-xs font-black text-[#F95700] tracking-wider uppercase"
                            >
                                PUSAT EDUKASI & INFORMASI IT
                            </span>
                        </div>

                        <!-- Judul Besar -->
                        <h1
                            class="text-3xl sm:text-4xl lg:text-[46px] font-black text-slate-900 tracking-tight leading-[1.15]"
                        >
                            Pusat Informasi &<br />
                            <span class="text-[#F95700]">Pengetahuan IT</span>
                        </h1>

                        <!-- Deskripsi -->
                        <p
                            class="text-xs sm:text-sm md:text-base text-slate-600 max-w-xl font-normal leading-relaxed"
                        >
                            Pusat informasi kompetisi IT, workshop, materi belajar
                            edukatif, serta modul pembelajaran terpadu.
                        </p>
                    </div>

                    <Link
                        v-if="canManageInformasi"
                        :href="route('admin.informasi.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold shadow-sm transition self-start sm:self-end shrink-0"
                    >
                        <span>Kelola Informasi</span>
                    </Link>
                </div>

                <section v-if="mainBanner" class="main-push-banner relative overflow-hidden rounded-3xl sm:rounded-[32px] text-white">
                    <img :src="resolveStorageUrl(mainBanner.image_path)" :alt="`Banner ${mainBanner.title}`" class="absolute inset-0 h-full w-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-r from-[#171b20]/90 via-[#171b20]/65 to-[#171b20]/15"></div>
                    <div class="relative z-10 max-w-3xl px-6 py-10 sm:px-10 sm:py-14 lg:px-14 lg:py-16">
                        <span class="mb-4 inline-flex rounded-md border border-white/30 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em]">Sorotan HIMATIF</span>
                        <h2 class="text-2xl font-black leading-tight tracking-tight sm:text-4xl lg:text-5xl">{{ mainBanner.title }}</h2>
                        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-white/90 sm:text-base">{{ mainBanner.description }}</p>
                        <a v-if="mainBanner.button_url && mainBanner.button_label" :href="mainBanner.button_url" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex min-h-11 items-center rounded-lg bg-[#F95700] px-5 py-3 text-sm font-bold text-white transition hover:bg-orange-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            {{ mainBanner.button_label }}
                        </a>
                    </div>
                </section>
                <!-- 3. Koleksi Warta: Filter & Pencarian -->
                <div class="space-y-6">
                    <div
                        class="flex flex-col md:flex-row md:items-end justify-between gap-4"
                    >
                        <div>
                            <span
                                class="text-xs font-bold tracking-widest text-[#F95700] uppercase block mb-1"
                            >
                                KOLEKSI WARTA
                            </span>
                            <h2
                                class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight"
                            >
                                Eksplorasi Informasi Terbaru
                            </h2>
                        </div>

                        <!-- Kotak Pencarian -->
                        <div class="w-full md:w-80 relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari lomba, modul, atau workshop..."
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

                    <!-- Filter Kategori Pills -->
                    <div
                        class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none select-none"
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

                    <!-- 4. Grid Kartu Informasi (4 Kolom Responsive Sesuai Permintaan) -->
                    <div
                        v-if="filteredArticles.length > 0"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6"
                    >
                        <Link
                            v-for="item in filteredArticles"
                            :key="item.id"
                            :href="route('informasi.show', item.id)"
                            class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-orange-300 transition-all duration-300 overflow-hidden flex flex-col justify-between group cursor-pointer"
                        >
                            <div>
                                <!-- Thumbnail Gambar dengan Badge Kategori -->
                                <div class="p-3 pb-0">
                                    <div
                                        class="relative overflow-hidden rounded-xl aspect-[16/10] bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center"
                                    >
                                        <img
                                            v-if="item.image && !brokenImages[item.id]"
                                            :src="item.image"
                                            :alt="item.title"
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
                                                item.placeholderIcon || "📰"
                                            }}</span>
                                            <span
                                                class="text-[11px] font-black tracking-wider uppercase text-slate-200"
                                                >{{
                                                    item.placeholderLabel ||
                                                    "Dokumentasi Warta"
                                                }}</span
                                            >
                                            <span
                                                class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[190px]"
                                                >{{
                                                    item.placeholderSub ||
                                                    item.title
                                                }}</span
                                            >
                                        </div>
                                        <!-- Badge Kategori di Atas Gambar -->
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
                                        <span class="truncate">{{
                                            item.date
                                        }}</span>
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
                                class="px-4 sm:px-5 pb-4 sm:pb-5 pt-1 flex items-center justify-between border-t border-slate-100"
                            >
                                <span
                                    class="text-xs font-bold transition group-hover:underline"
                                    :class="item.actionClass"
                                >
                                    {{ item.actionText }}
                                </span>
                                <span
                                    class="text-slate-400 group-hover:text-[#F95700] group-hover:translate-x-1 transition text-sm"
                                >
                                    →
                                </span>
                            </div>
                        </Link>
                    </div>

                    <!-- State Kosong jika Belum Ada Artikel / Pencarian Tidak Ditemukan -->
                    <div
                        v-else
                        class="text-center py-16 bg-white rounded-3xl border border-slate-200/80 p-8"
                    >
                        <div class="text-4xl mb-3">{{ articleList.length === 0 ? '📰' : '🔍' }}</div>
                        <h3 class="text-lg font-bold text-slate-800">
                            {{ articleList.length === 0 ? 'Belum ada informasi yang diterbitkan' : 'Tidak ada informasi yang sesuai' }}
                        </h3>
                        <p
                            class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto"
                        >
                            {{
                                articleList.length === 0
                                    ? 'Artikel informasi dari pengurus Infokom akan tampil di sini setelah berstatus Terbit.'
                                    : 'Coba gunakan kata kunci lain atau pilih kategori "Semua" untuk melihat seluruh warta.'
                            }}
                        </p>
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                            <button
                                v-if="articleList.length > 0"
                                type="button"
                                @click="
                                    activeCategory = 'Semua';
                                    searchQuery = '';
                                "
                                class="px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition"
                            >
                                Reset Filter
                            </button>
                            <Link
                                v-if="canManageInformasi"
                                :href="route('admin.informasi.index')"
                                class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition"
                            >
                                Tulis Informasi di Admin →
                            </Link>
                        </div>
                    </div>

                    <!-- 5. Pagination Bar -->
                    <nav
                        v-if="articles.links && articles.links.length > 3"
                        class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 pt-6 select-none"
                        aria-label="Halaman informasi"
                    >
                        <template v-for="(link, index) in articles.links" :key="index">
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
.main-push-banner {
    min-height: 320px;
    background: #27302d;
}

@media (max-width: 640px) {
    .main-push-banner {
        min-height: 280px;
    }
}

</style>
