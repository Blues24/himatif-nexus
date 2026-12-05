<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { sanitizeRichText } from '@/Components/Admin/sanitizeRichText';

const props = defineProps({
    article: { type: Object, required: true },
    relatedArticles: { type: Array, default: () => [] },
});

const contentText = (content) => {
    if (typeof content !== 'string') return JSON.stringify(content ?? '');
    try {
        const decoded = JSON.parse(content);
        return typeof decoded === 'string' ? decoded : JSON.stringify(decoded, null, 2);
    } catch {
        return content;
    }
};

const contentHtml = () => {
    const content = contentText(props.article.text_konten).trim();
    if (!content) return '';
    if (/<\/?[a-z][\s\S]*>/i.test(content)) return sanitizeRichText(content);

    return content.split(/\n{2,}/)
        .map((paragraph) => `<p>${sanitizeRichText(paragraph.trim().replace(/\n/g, '<br>'))}</p>`)
        .filter((paragraph) => paragraph !== '<p></p>')
        .join('');
};

const formatDate = (date) => date
    ? new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : 'Tanggal tidak tersedia';
</script>

<template>
    <Head :title="`${article.judul} · Informasi HIMATIF`" />

    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 pb-16">
            <article class="mx-auto max-w-3xl space-y-7 px-4 py-10 sm:px-6 lg:px-8">
                <Link :href="route('informasi')" class="inline-flex min-h-10 items-center text-sm font-semibold text-emerald-800 hover:text-emerald-950">Kembali ke informasi</Link>
                <header class="space-y-4">
                    <span class="inline-flex rounded-md bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900">{{ article.kategori }}</span>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ article.judul }}</h1>
                    <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-500"><span>{{ article.user?.nama || 'Tim Infokom' }}</span><time :datetime="article.created_at">{{ formatDate(article.created_at) }}</time></div>
                </header>
                <img v-if="article.thumbnail_path" :src="`/storage/${article.thumbnail_path}`" :alt="article.judul" class="max-h-[440px] w-full rounded-xl object-cover" />
                <div class="article-rich-content rounded-xl border border-slate-200 bg-white p-5 text-base leading-8 text-slate-700 sm:p-8" v-html="contentHtml()" />
            </article>

            <section v-if="relatedArticles.length" class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8">
                <h2 class="text-xl font-bold text-slate-900">Artikel lain</h2>
                <div class="grid gap-4 md:grid-cols-3">
                    <Link v-for="related in relatedArticles" :key="related.formatif_id" :href="route('informasi.show', related.formatif_id)" class="rounded-xl border border-slate-200 bg-white p-5 text-slate-900 hover:border-emerald-700">
                        <span class="text-xs text-slate-500">{{ related.kategori }}</span><strong class="mt-2 block">{{ related.judul }}</strong>
                    </Link>
                </div>
            </section>
        </main>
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
