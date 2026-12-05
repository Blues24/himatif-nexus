<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { resolveStorageUrl } from "@/utils/storageUrl";
import { extractFormatifParagraphs, parseFormatifText } from "@/utils/formatifContent";

const props = defineProps({
    id: {
        type: [Number, String],
        default: 1,
    },
    article: {
        type: Object,
        default: null,
    },
    relatedArticles: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const canManageInformasi = computed(() =>
    ["bph", "infokom"].includes(page.props.auth?.user?.role_slug),
);

const imageBroken = ref(false);

const formatDate = (date) => date
    ? new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : 'Tanggal belum tersedia';

const currentArticle = computed(() => {
    const text = parseFormatifText(props.article?.text_konten);
    const paras = extractFormatifParagraphs(props.article?.text_konten);
    const category = props.article?.kategori || "Formatif";
    const wordCount = text.trim() ? text.trim().split(/\s+/).length : 0;
    const readMinutes = Math.max(1, Math.ceil(wordCount / 200));

    return {
        id: props.article?.formatif_id || props.id,
        title: props.article?.judul || "Artikel Informasi",
        desc: text.length > 160 ? `${text.slice(0, 160)}...` : text,
        category,
        badgeText: category,
        badgeClass: "bg-[#F95700] text-white font-bold",
        date: formatDate(props.article?.created_at),
        author: props.article?.user?.nama || "Divisi Infokom",
        authorRole: "Pengurus HIMATIF POLINDRA",
        readTime: `${readMinutes} Menit Baca`,
        image: resolveStorageUrl(props.article?.thumbnail_path),
        placeholderIcon: "📰",
        placeholderLabel: "DOKUMENTASI WARTA",
        placeholderSub: category,
        tags: [category, "POLINDRA", "HIMATIF"],
        paragraphs: paras.length ? paras : (text ? [text] : []),
    };
});

// Artikel Lainnya (Terkait)
const relatedArticles = computed(() => {
    if (!props.relatedArticles || props.relatedArticles.length === 0) {
        return [];
    }

    return props.relatedArticles.map((rel) => ({
        id: rel.formatif_id,
        title: rel.judul,
        category: rel.kategori || "Formatif",
        date: formatDate(rel.created_at),
    }));
});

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
    const title = encodeURIComponent(currentArticle.value.title);
    const url = encodeURIComponent(window.location.href);
    window.open(
        `https://api.whatsapp.com/send?text=${title}%20-%20${url}`,
        "_blank",
    );
};
</script>

<template>
    <Head :title="`${currentArticle.title} - HIMATIF POLINDRA`" />

    <AuthenticatedLayout>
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
                            :href="route('informasi')"
                            class="hover:text-orange-600 transition"
                            >Informasi</Link
                        >
                        <span>/</span>
                        <span
                            class="text-slate-800 font-semibold truncate max-w-[200px] sm:max-w-xs"
                        >
                            {{ currentArticle.category }}
                        </span>
                    </nav>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="canManageInformasi"
                            :href="route('admin.informasi.index', { edit: currentArticle.id })"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition"
                        >
                            <span>Edit di Admin →</span>
                        </Link>
                        <Link
                            :href="route('informasi')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:text-orange-600 hover:border-orange-300 shadow-xs transition"
                        >
                            <span>←</span>
                            <span>Kembali ke Semua Informasi</span>
                        </Link>
                    </div>
                </div>

                <!-- 2. Header Artikel -->
                <header class="space-y-4 text-left">
                    <!-- Badge Kategori -->
                    <div class="inline-block">
                        <span
                            class="px-3.5 py-1.5 rounded-full text-xs font-black uppercase tracking-wider shadow-xs"
                            :class="currentArticle.badgeClass"
                        >
                            {{ currentArticle.category }}
                        </span>
                    </div>

                    <!-- Judul Besar Artikel -->
                    <h1
                        class="text-2xl sm:text-4xl lg:text-[42px] font-black text-slate-900 tracking-tight leading-[1.2]"
                    >
                        {{ currentArticle.title }}
                    </h1>

                    <!-- Meta Author & Tanggal -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-4 pt-2 pb-4 border-b border-slate-200 text-xs sm:text-sm text-slate-600 font-medium"
                    >
                        <div class="flex items-center gap-3">
                            <!-- Avatar Inisial -->
                            <div
                                class="w-10 h-10 rounded-full bg-gradient-to-tr from-orange-500 to-amber-500 text-white font-black flex items-center justify-center text-sm shadow-xs shrink-0"
                            >
                                📢
                            </div>
                            <div>
                                <div class="font-bold text-slate-900">
                                    {{ currentArticle.author }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    {{ currentArticle.authorRole }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 text-xs sm:text-sm">
                            <span
                                class="flex items-center gap-1.5 text-slate-500"
                            >
                                <span>📅</span>
                                <span>{{ currentArticle.date }}</span>
                            </span>
                            <span class="text-slate-300">•</span>
                            <span
                                class="flex items-center gap-1.5 text-slate-500"
                            >
                                <span>⏱️</span>
                                <span>{{ currentArticle.readTime }}</span>
                            </span>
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
                            v-if="currentArticle.image && !imageBroken"
                            :src="currentArticle.image"
                            :alt="currentArticle.title"
                            class="w-full h-full object-cover"
                            @error="imageBroken = true"
                        />
                        <div
                            v-else
                            class="flex flex-col items-center justify-center text-center p-8"
                        >
                            <span class="text-6xl mb-2">{{
                                currentArticle.placeholderIcon || "📰"
                            }}</span>
                            <span
                                class="text-base sm:text-lg font-black tracking-wider uppercase text-white"
                            >
                                {{
                                    currentArticle.placeholderLabel ||
                                    "DOKUMENTASI WARTA"
                                }}
                            </span>
                            <span
                                class="text-xs sm:text-sm text-slate-400 mt-1 max-w-md"
                            >
                                {{
                                    currentArticle.placeholderSub ||
                                    currentArticle.title
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 4. Konten Utama Artikel (Layout 2 Kolom di Desktop) -->
                <div
                    class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 text-left pt-2"
                >
                    <!-- Kolom Kiri: Isi Artikel (8 Kolom) -->
                    <main class="lg:col-span-8 space-y-6">
                        <!-- Lead Paragraph (Highlight Box) -->
                        <div
                            class="p-5 sm:p-6 rounded-2xl bg-orange-50 border-l-4 border-orange-500 text-slate-800 text-sm sm:text-base font-semibold leading-relaxed shadow-xs"
                        >
                            {{ currentArticle.desc }}
                        </div>

                        <!-- Paragraf Isi Artikel -->
                        <div
                            class="space-y-4 text-slate-700 text-sm sm:text-base leading-relaxed"
                        >
                            <p
                                v-for="(p, idx) in currentArticle.paragraphs"
                                :key="idx"
                                class="text-justify whitespace-pre-line"
                            >
                                {{ p }}
                            </p>
                        </div>

                        <!-- Tags Topik -->
                        <div
                            class="pt-4 flex flex-wrap items-center gap-2 border-t border-slate-200"
                        >
                            <span class="text-xs font-bold text-slate-400 mr-1"
                                >Label Topik:</span
                            >
                            <span
                                v-for="tag in currentArticle.tags"
                                :key="tag"
                                class="px-3 py-1 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-orange-50 hover:text-orange-600 transition"
                            >
                                #{{ tag }}
                            </span>
                        </div>

                        <!-- Bagikan Artikel -->
                        <div
                            class="p-5 rounded-2xl bg-white border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-6"
                        >
                            <div class="space-y-0.5">
                                <div
                                    class="text-xs font-black uppercase text-slate-400 tracking-wider"
                                >
                                    Bagikan Warta Ini
                                </div>
                                <div class="text-xs text-slate-600">
                                    Ajak teman kamu untuk membaca artikel
                                    informatif ini.
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="shareToWhatsApp"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-xs transition"
                                >
                                    <span>💬 WhatsApp</span>
                                </button>
                                <button
                                    type="button"
                                    @click="copyCurrentUrl"
                                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs flex items-center gap-1.5 transition"
                                >
                                    <span>{{
                                        isCopied
                                            ? "✓ Tersalin!"
                                            : "🔗 Salin Tautan"
                                    }}</span>
                                </button>
                            </div>
                        </div>
                    </main>

                    <!-- Kolom Kanan: Sidebar Widget (4 Kolom) -->
                    <aside class="lg:col-span-4 space-y-6">
                        <!-- Card Penulis / Divisi Pengelola -->
                        <div
                            class="p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-3"
                        >
                            <div
                                class="text-xs font-black text-orange-600 uppercase tracking-widest"
                            >
                                PENERBIT RESMI
                            </div>
                            <h3 class="text-base font-black text-slate-900">
                                HIMATIF POLINDRA
                            </h3>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Himpunan Mahasiswa Teknik Informatika Politeknik
                                Negeri Indramayu sebagai wadah publikasi
                                edukasi, event kompetisi, dan warta civitas
                                kampus.
                            </p>
                            <div class="pt-2">
                                <Link
                                    :href="route('informasi')"
                                    class="block w-full py-2.5 px-4 rounded-xl text-center bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition"
                                >
                                    Lihat Seluruh Arsip Warta
                                </Link>
                            </div>
                        </div>

                        <!-- Card Artikel Terkait -->
                        <div
                            v-if="relatedArticles.length > 0"
                            class="p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-4"
                        >
                            <div
                                class="text-xs font-black text-slate-400 uppercase tracking-widest"
                            >
                                ARTIKEL TERKAIT LAINNYA
                            </div>

                            <div class="space-y-3 divide-y divide-slate-100">
                                <div
                                    v-for="rel in relatedArticles"
                                    :key="rel.id"
                                    class="pt-3 first:pt-0 space-y-1 group"
                                >
                                    <span
                                        class="text-[10px] font-bold text-orange-600 uppercase tracking-wider block"
                                    >
                                        {{ rel.category }}
                                    </span>
                                    <Link
                                        :href="route('informasi.show', rel.id)"
                                        class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-orange-600 transition line-clamp-2 block leading-snug"
                                    >
                                        {{ rel.title }}
                                    </Link>
                                    <span
                                        class="text-[11px] text-slate-400 block"
                                        >📅 {{ rel.date }}</span
                                    >
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
.article-rich-content > :first-child {
    margin-top: 0;
}

.article-rich-content > :last-child {
    margin-bottom: 0;
}

.article-rich-content ul,
.article-rich-content ol {
    padding-left: 1.5rem;
}

.article-rich-content ul {
    list-style: disc;
}

.article-rich-content ol {
    list-style: decimal;
}

.article-rich-content blockquote {
    border-left: 3px solid #FE6504;
    padding-left: 1rem;
    color: #475569;
}

.article-rich-content a {
    color: #07546d;
    text-decoration: underline;
}
</style>
