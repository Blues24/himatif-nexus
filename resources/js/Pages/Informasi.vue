<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    articles: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
    latestEvent: { type: Object, default: null },
});

const search = ref('');
const category = ref('semua');

const articleRows = computed(() => props.articles.data || []);
const categories = computed(() => [...new Set(articleRows.value.map((article) => article.kategori))]);

const contentText = (content) => {
    if (typeof content !== 'string') return JSON.stringify(content ?? '');
    try {
        const decoded = JSON.parse(content);
        return typeof decoded === 'string' ? decoded : JSON.stringify(decoded);
    } catch {
        return content;
    }
};

const rows = computed(() => articleRows.value.filter((article) => {
    const matchesCategory = category.value === 'semua' || article.kategori === category.value;
    const matchesSearch = `${article.judul} ${article.kategori} ${contentText(article.text_konten)}`
        .toLowerCase()
        .includes(search.value.toLowerCase());
    return matchesCategory && matchesSearch;
}));

const excerpt = (article) => contentText(article.text_konten).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').slice(0, 180);
const formatDate = (date) => date
    ? new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : 'Tanggal tidak tersedia';
</script>

<template>
    <Head title="Informasi HIMATIF" />

    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 pb-16">
            <div class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
                <header class="space-y-2">
                    <p class="text-sm font-semibold text-emerald-800">Artikel HIMATIF</p>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Informasi</h1>
                    <p class="max-w-2xl text-slate-600">{{ articles.total }} artikel diterbitkan oleh tim Infokom.</p>
                </header>

                <section v-if="latestEvent" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <img v-if="latestEvent.gambar_kegiatan" :src="`/storage/${latestEvent.gambar_kegiatan}`" :alt="`Banner ${latestEvent.nama_kegiatan}`" class="h-52 w-full object-cover sm:h-64" />
                    <div class="space-y-5 p-5 sm:p-7">
                        <div><span class="inline-flex rounded-full bg-orange-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-orange-800">Kegiatan terbaru</span><h2 class="mt-3 text-2xl font-bold text-slate-900">{{ latestEvent.nama_kegiatan }}</h2><p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ latestEvent.deskripsi_kegiatan }}</p></div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-xl border border-slate-200 p-4"><span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal acara</span><strong class="mt-1 block text-sm text-slate-900">{{ formatDate(latestEvent.tanggal_pelaksanaan) }}</strong></div>
                            <div class="rounded-xl border border-slate-200 p-4"><span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu pelaksanaan</span><strong class="mt-1 block text-sm text-slate-900">{{ latestEvent.waktu_pelaksanaan || 'Belum diatur' }}</strong></div>
                            <div class="rounded-xl border border-slate-200 p-4"><span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Lokasi kegiatan</span><strong class="mt-1 block text-sm text-slate-900">{{ latestEvent.lokasi_kegiatan || 'Belum diatur' }}</strong></div>
                            <div class="rounded-xl border border-slate-200 p-4"><span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Target sasaran</span><strong class="mt-1 block text-sm text-slate-900">{{ latestEvent.target_sasaran || 'Belum diatur' }}</strong></div>
                        </div>
                        <a v-if="latestEvent.tautan_pendaftaran" :href="latestEvent.tautan_pendaftaran" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#FE6504] px-5 py-3 text-sm font-semibold text-[#073747] hover:bg-orange-600">Daftar sekarang / isi formulir</a>
                    </div>
                </section>

                <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row">
                    <label class="flex-1"><span class="sr-only">Cari artikel</span><input v-model="search" type="search" placeholder="Cari judul atau isi artikel" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700" /></label>
                    <label><span class="sr-only">Filter kategori</span><select v-model="category" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700 sm:w-52"><option value="semua">Semua kategori</option><option v-for="item in categories" :key="item" :value="item">{{ item }}</option></select></label>
                </section>

                <section v-if="rows.length" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <article v-for="article in rows" :key="article.formatif_id" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <img v-if="article.thumbnail_path" :src="`/storage/${article.thumbnail_path}`" :alt="article.judul" class="h-44 w-full object-cover" />
                        <div v-else class="flex h-36 items-end bg-emerald-950 p-5 text-emerald-100"><span class="text-sm font-semibold">{{ article.kategori }}</span></div>
                        <div class="space-y-3 p-5">
                            <div class="flex items-center justify-between gap-3 text-xs text-slate-500"><span>{{ article.kategori }}</span><time :datetime="article.created_at">{{ formatDate(article.created_at) }}</time></div>
                            <h2 class="text-lg font-semibold leading-snug text-slate-900">{{ article.judul }}</h2>
                            <p class="text-sm leading-6 text-slate-600">{{ excerpt(article) }}{{ excerpt(article).length >= 180 ? '…' : '' }}</p>
                            <Link :href="route('informasi.show', article.formatif_id)" class="inline-flex min-h-10 items-center font-semibold text-emerald-800 hover:text-emerald-950">Baca artikel</Link>
                        </div>
                    </article>
                </section>
                <div v-else class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <h2 class="font-semibold text-slate-900">Belum ada artikel yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Ubah pencarian atau pilih kategori lain.</p>
                </div>

                <nav v-if="articles.links?.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Halaman informasi">
                    <template v-for="(link, index) in articles.links" :key="index">
                        <Link v-if="link.url" :href="link.url" class="rounded-md border px-3 py-2 text-sm" :class="link.active ? 'border-emerald-800 bg-emerald-800 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" v-html="link.label" />
                        <span v-else class="rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-400" v-html="link.label" />
                    </template>
                </nav>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
