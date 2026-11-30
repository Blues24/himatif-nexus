<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    kegiatans: { type: Object, default: () => ({ data: [], links: [] }) },
    upcoming: { type: Array, default: () => [] },
});

const search = ref('');
const statusFilter = ref('semua');

const rows = computed(() => (props.kegiatans.data || []).filter((activity) => {
    const matchesSearch = `${activity.nama_kegiatan} ${activity.deskripsi_kegiatan}`
        .toLowerCase()
        .includes(search.value.toLowerCase());
    const matchesStatus = statusFilter.value === 'semua'
        || (statusFilter.value === 'akan_datang' && ['rencana', 'berjalan'].includes(activity.status_kegiatan))
        || (statusFilter.value === 'selesai' && activity.status_kegiatan === 'selesai');
    return matchesSearch && matchesStatus;
}));

const formatDate = (date) => date
    ? new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : 'Tanggal belum ditentukan';

const statusLabel = (status) => ({ rencana: 'Akan datang', berjalan: 'Berlangsung', selesai: 'Selesai' }[status] || status);
const statusClass = (status) => ({ rencana: 'bg-amber-100 text-amber-800', berjalan: 'bg-emerald-100 text-emerald-800', selesai: 'bg-slate-100 text-slate-700' }[status] || 'bg-slate-100 text-slate-700');
</script>

<template>
    <Head title="Kegiatan HIMATIF" />

    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 pb-16">
            <div class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
                <header class="space-y-2">
                    <p class="text-sm font-semibold text-emerald-800">Agenda HIMATIF</p>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Kegiatan</h1>
                    <p class="max-w-2xl text-slate-600">Lihat agenda yang dikelola pengurus Infokom.</p>
                </header>

                <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row">
                    <label class="flex-1"><span class="sr-only">Cari kegiatan</span><input v-model="search" type="search" placeholder="Cari kegiatan" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700" /></label>
                    <label><span class="sr-only">Filter status</span><select v-model="statusFilter" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700 sm:w-48"><option value="semua">Semua kegiatan</option><option value="akan_datang">Akan datang</option><option value="selesai">Selesai</option></select></label>
                </section>

                <section v-if="rows.length" class="grid gap-4 md:grid-cols-2">
                    <article v-for="activity in rows" :key="activity.kegiatan_id" class="flex min-h-52 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <img v-if="activity.gambar_kegiatan" :src="`/storage/${activity.gambar_kegiatan}`" :alt="`Foto ${activity.nama_kegiatan}`" class="h-48 w-full object-cover" />
                        <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-4">
                            <h2 class="text-lg font-semibold text-slate-900">{{ activity.nama_kegiatan }}</h2>
                            <span class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold" :class="statusClass(activity.status_kegiatan)">{{ statusLabel(activity.status_kegiatan) }}</span>
                        </div>
                        <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ activity.deskripsi_kegiatan }}</p>
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-5 text-sm text-slate-500">
                            <time :datetime="String(activity.tanggal_pelaksanaan).slice(0, 10)">{{ formatDate(activity.tanggal_pelaksanaan) }}</time>
                            <Link :href="route('kegiatan.show', activity.kegiatan_id)" class="font-semibold text-emerald-800 hover:text-emerald-950">Lihat detail</Link>
                        </div>
                        </div>
                    </article>
                </section>
                <div v-else class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <h2 class="font-semibold text-slate-900">Belum ada kegiatan yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Ubah pencarian atau filter status.</p>
                </div>

                <nav v-if="kegiatans.links?.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Halaman kegiatan">
                    <template v-for="(link, index) in kegiatans.links" :key="index">
                        <Link v-if="link.url" :href="link.url" class="rounded-md border px-3 py-2 text-sm" :class="link.active ? 'border-emerald-800 bg-emerald-800 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" v-html="link.label" />
                        <span v-else class="rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-400" v-html="link.label" />
                    </template>
                </nav>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
