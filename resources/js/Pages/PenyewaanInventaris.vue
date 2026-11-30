<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const page = usePage();
const search = ref('');
const conditionFilter = ref('semua');
const selectedItem = ref(null);
const form = useForm({
    inventaris_alat_id: '',
    jumlah_pinjam: 1,
    tanggal_pinjam: '',
    tanggal_kembali: '',
});

const rows = computed(() => props.items.filter((item) => {
    const matchesSearch = item.nama_barang.toLowerCase().includes(search.value.toLowerCase());
    return matchesSearch && (conditionFilter.value === 'semua' || item.kondisi === conditionFilter.value);
}));

const availableUnits = computed(() => props.items.reduce((total, item) =>
    total + (item.kondisi === 'baik' ? Number(item.stok) : 0), 0));

const openRequest = (item) => {
    selectedItem.value = item;
    form.clearErrors();
    form.inventaris_alat_id = item.inventaris_id;
    form.jumlah_pinjam = 1;
    form.tanggal_pinjam = '';
    form.tanggal_kembali = '';
};

const closeRequest = () => {
    selectedItem.value = null;
    form.clearErrors();
};

const submitRequest = () => {
    form.post(route('penyewaan.store'), {
        preserveScroll: true,
        onSuccess: () => closeRequest(),
    });
};

const conditionLabel = (condition) => ({ baik: 'Baik', rusak: 'Rusak', hilang: 'Hilang' }[condition] || condition);
</script>

<template>
    <Head title="Peminjaman Inventaris HIMATIF" />

    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 pb-16">
            <div class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
                <header class="space-y-2">
                    <p class="text-sm font-semibold text-emerald-800">Inventaris HIMATIF</p>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Peminjaman alat</h1>
                    <p class="max-w-2xl text-slate-600">Lihat kondisi dan jumlah alat yang tercatat sebelum mengajukan peminjaman.</p>
                </header>

                <section class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5"><span class="text-sm text-slate-600">Jenis alat tercatat</span><strong class="mt-2 block text-2xl text-slate-900">{{ items.length }}</strong></div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5"><span class="text-sm text-slate-600">Unit kondisi baik</span><strong class="mt-2 block text-2xl text-slate-900">{{ availableUnits }}</strong></div>
                </section>

                <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row">
                    <label class="flex-1"><span class="sr-only">Cari alat</span><input v-model="search" type="search" placeholder="Cari nama alat" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700" /></label>
                    <label><span class="sr-only">Filter kondisi</span><select v-model="conditionFilter" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700 sm:w-48"><option value="semua">Semua kondisi</option><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="hilang">Hilang</option></select></label>
                </section>

                <section v-if="rows.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="item in rows" :key="item.inventaris_id" class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <img v-if="item.gambar_barang" :src="`/storage/${item.gambar_barang}`" :alt="`Foto ${item.nama_barang}`" class="h-48 w-full object-cover" />
                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex items-start justify-between gap-3"><h2 class="text-lg font-semibold text-slate-900">{{ item.nama_barang }}</h2><span class="rounded-md px-2.5 py-1 text-xs font-semibold" :class="item.kondisi === 'baik' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'">{{ conditionLabel(item.kondisi) }}</span></div>
                            <p class="mt-3 text-sm text-slate-600">{{ item.stok }} unit tercatat</p>
                            <button v-if="page.props.auth?.user && item.kondisi === 'baik' && item.stok > 0" type="button" class="mt-6 inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800" @click="openRequest(item)">Ajukan peminjaman</button>
                            <Link v-else-if="!page.props.auth?.user && item.kondisi === 'baik' && item.stok > 0" :href="route('login')" class="mt-6 inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900">Masuk untuk meminjam</Link>
                            <span v-else class="mt-6 inline-flex min-h-10 items-center text-sm font-medium text-slate-500">Belum tersedia untuk dipinjam</span>
                        </div>
                    </article>
                </section>
                <div v-else class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center"><h2 class="font-semibold text-slate-900">Inventaris belum tersedia</h2><p class="mt-1 text-sm text-slate-600">Ubah pencarian atau coba filter kondisi lain.</p></div>
            </div>
        </main>

        <div v-if="selectedItem" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4" @click.self="closeRequest">
            <section class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl sm:p-7" role="dialog" aria-modal="true" aria-labelledby="rental-title">
                <div class="flex items-start justify-between gap-4"><div><h2 id="rental-title" class="text-xl font-bold text-slate-900">Ajukan peminjaman</h2><p class="mt-1 text-sm text-slate-600">{{ selectedItem.nama_barang }} · {{ selectedItem.stok }} unit tersedia</p></div><button type="button" class="rounded-md p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup formulir" @click="closeRequest">×</button></div>
                <form class="mt-6 space-y-4" @submit.prevent="submitRequest">
                    <label class="block text-sm font-medium text-slate-700">Jumlah unit<input v-model="form.jumlah_pinjam" type="number" min="1" :max="selectedItem.stok" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-emerald-700 focus:ring-emerald-700" /><small v-if="form.errors.jumlah_pinjam" class="mt-1 block text-red-700">{{ form.errors.jumlah_pinjam }}</small></label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-medium text-slate-700">Tanggal pinjam<input v-model="form.tanggal_pinjam" type="date" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-emerald-700 focus:ring-emerald-700" /><small v-if="form.errors.tanggal_pinjam" class="mt-1 block text-red-700">{{ form.errors.tanggal_pinjam }}</small></label>
                        <label class="block text-sm font-medium text-slate-700">Tanggal kembali<input v-model="form.tanggal_kembali" type="date" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-emerald-700 focus:ring-emerald-700" /><small v-if="form.errors.tanggal_kembali" class="mt-1 block text-red-700">{{ form.errors.tanggal_kembali }}</small></label>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2 pt-2"><button type="button" class="min-h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="closeRequest">Batal</button><button type="submit" :disabled="form.processing" class="min-h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">{{ form.processing ? 'Mengirim…' : 'Kirim permohonan' }}</button></div>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
