<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';

const props = defineProps({
    events: { type: Object, default: () => ({ data: [], links: [] }) },
});

const search = ref('');
const statusFilter = ref('semua');
const editingId = ref(null);
const form = useForm({
    nama_kegiatan: '',
    deskripsi_kegiatan: '',
    tanggal_pelaksanaan: '',
    status_kegiatan: 'rencana',
    gambar_kegiatan: null,
});

const rows = computed(() => (props.events.data || []).filter((event) => {
    const matchesSearch = `${event.nama_kegiatan} ${event.deskripsi_kegiatan}`
        .toLowerCase()
        .includes(search.value.toLowerCase());
    return matchesSearch && (statusFilter.value === 'semua' || event.status_kegiatan === statusFilter.value);
}));

const formatDate = (date) => date
    ? new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
    : 'Tanggal belum diatur';

const resetForm = () => {
    editingId.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const editEvent = (event) => {
    editingId.value = event.kegiatan_id;
    form.clearErrors();
    form.nama_kegiatan = event.nama_kegiatan;
    form.deskripsi_kegiatan = event.deskripsi_kegiatan;
    form.tanggal_pelaksanaan = String(event.tanggal_pelaksanaan).slice(0, 10);
    form.status_kegiatan = event.status_kegiatan;
    form.gambar_kegiatan = null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const saveEvent = () => {
    const options = { preserveScroll: true, onSuccess: resetForm };
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(`/kegiatan/${editingId.value}`, options);
        return;
    }
    form.post('/kegiatan', options);
};

const deleteEvent = (event) => {
    if (window.confirm(`Hapus kegiatan “${event.nama_kegiatan}”?`)) {
        router.delete(`/kegiatan/${event.kegiatan_id}`, { preserveScroll: true });
    }
};

const statusLabel = (status) => ({
    rencana: 'Rencana',
    berjalan: 'Berjalan',
    selesai: 'Selesai',
}[status] || status);

const statusClass = (status) => ({
    rencana: 'status-info',
    berjalan: 'status-success',
    selesai: 'status-neutral',
}[status] || 'status-neutral');
</script>

<template>
    <Head title="Kegiatan" />

    <AdminLayout title="Kegiatan" subtitle="Atur agenda yang akan dilihat pengguna di halaman kegiatan.">
        <template #actions>
            <button class="admin-button primary" type="button" @click="resetForm">Tambah kegiatan</button>
        </template>

        <div class="admin-grid">
            <section class="admin-panel">
                <div class="admin-panel-heading">
                    <div><h2>Daftar kegiatan</h2><p>{{ events.total ?? rows.length }} kegiatan tersimpan</p></div>
                </div>
                <div class="admin-toolbar">
                    <label class="admin-search"><span class="visually-hidden">Cari kegiatan</span><input v-model="search" type="search" placeholder="Cari nama atau deskripsi" /></label>
                    <select v-model="statusFilter" class="admin-select" aria-label="Filter status kegiatan">
                        <option value="semua">Semua status</option>
                        <option value="rencana">Rencana</option>
                        <option value="berjalan">Berjalan</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                <div v-if="rows.length" class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            <tr v-for="event in rows" :key="event.kegiatan_id">
                                <td><div class="admin-item-with-image"><img v-if="event.gambar_kegiatan" :src="`/storage/${event.gambar_kegiatan}`" :alt="`Foto ${event.nama_kegiatan}`" /><span><strong>{{ event.nama_kegiatan }}</strong><small>{{ event.deskripsi_kegiatan }}</small></span></div></td>
                                <td>{{ formatDate(event.tanggal_pelaksanaan) }}</td>
                                <td><span class="admin-status" :class="statusClass(event.status_kegiatan)">{{ statusLabel(event.status_kegiatan) }}</span></td>
                                <td class="admin-row-actions"><button class="admin-text-button" type="button" @click="editEvent(event)">Edit</button><button class="admin-text-button danger" type="button" @click="deleteEvent(event)">Hapus</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Belum ada kegiatan yang cocok.</strong><span>Atur filter atau tambahkan kegiatan baru.</span></div>
                <Pagination :links="events.links || []" />
            </section>

            <aside class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingId ? 'Edit kegiatan' : 'Kegiatan baru' }}</h2><p>Nama, tanggal, deskripsi, dan status tampil di halaman publik.</p></div></div>
                <form class="admin-form" @submit.prevent="saveEvent">
                    <label>Nama kegiatan<input v-model="form.nama_kegiatan" required maxlength="255" /><small v-if="form.errors.nama_kegiatan" class="field-error">{{ form.errors.nama_kegiatan }}</small></label>
                    <label>Deskripsi<textarea v-model="form.deskripsi_kegiatan" rows="4" required /><small v-if="form.errors.deskripsi_kegiatan" class="field-error">{{ form.errors.deskripsi_kegiatan }}</small></label>
                    <label>Tanggal pelaksanaan<input v-model="form.tanggal_pelaksanaan" type="date" required /><small v-if="form.errors.tanggal_pelaksanaan" class="field-error">{{ form.errors.tanggal_pelaksanaan }}</small></label>
                    <label>Foto kegiatan<input type="file" accept="image/jpeg,image/png,image/webp" @input="form.gambar_kegiatan = $event.target.files[0] || null" /><small v-if="form.errors.gambar_kegiatan" class="field-error">{{ form.errors.gambar_kegiatan }}</small><small>JPG, PNG, atau WebP; maksimal 2 MB.</small></label>
                    <label>Status<select v-model="form.status_kegiatan" required><option value="rencana">Rencana</option><option value="berjalan">Berjalan</option><option value="selesai">Selesai</option></select><small v-if="form.errors.status_kegiatan" class="field-error">{{ form.errors.status_kegiatan }}</small></label>
                    <div class="admin-form-actions">
                        <button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Simpan kegiatan' }}</button>
                        <button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button>
                    </div>
                </form>
            </aside>
        </div>
    </AdminLayout>
</template>
