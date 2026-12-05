<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { resolveStorageUrl } from '@/utils/storageUrl';
import { parseFormatifText } from '@/utils/formatifContent';

const props = defineProps({
    articles: { type: Object, default: () => ({ data: [], links: [] }) },
    latestEvent: { type: Object, default: null },
});

const search = ref('');
const statusFilter = ref('semua');
const editingId = ref(null);
const fileInput = ref(null);
const form = useForm({
    judul: '',
    kategori: '',
    text_konten: '',
    status: 'draft',
    thumbnail_path: null,
});

const rows = computed(() => (props.articles.data || []).filter((article) => {
    const matchesSearch = `${article.judul} ${article.kategori}`.toLowerCase().includes(search.value.toLowerCase());
    return matchesSearch && (statusFilter.value === 'semua' || article.status === statusFilter.value);
}));

const resetForm = () => {
    editingId.value = null;
    showArticleForm.value = false;
    imagePreview.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const openNewArticle = () => {
    resetForm();
    showArticleForm.value = true;
};

const editArticle = (article) => {
    activeTab.value = 'artikel';
    editingId.value = article.formatif_id;
    showArticleForm.value = true;
    form.clearErrors();
    form.judul = article.judul;
    form.kategori = article.kategori;
    form.text_konten = parseFormatifText(article.text_konten);
    form.status = article.status;
    form.thumbnail_path = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const editId = Number(params.get('edit'));
    if (editId) {
        const target = (props.articles.data || []).find((item) => item.formatif_id === editId);
        if (target) {
            editArticle(target);
        }
    }
});

const saveArticle = () => {
    form.text_konten = sanitizeRichText(editor.value?.innerHTML || form.text_konten);
    if (!form.text_konten.replace(/<[^>]*>/g, '').trim()) {
        form.setError('text_konten', 'Isi artikel wajib diisi.');
        return;
    }

    const url = editingId.value ? `/formatif/${editingId.value}` : '/formatif';
    form.transform((data) => ({
        ...data,
        text_konten: JSON.stringify(data.text_konten),
        ...(editingId.value ? { _method: 'patch' } : {}),
    })).post(url, { preserveScroll: true, onSuccess: resetForm });
};

const deleteArticle = (article) => {
    if (window.confirm(`Hapus artikel “${article.judul}”?`)) {
        router.delete(`/formatif/${article.formatif_id}`, { preserveScroll: true });
    }
};

const formatDate = (date) => date
    ? new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    : 'Tanggal belum ditentukan';
</script>

<template>
    <Head title="Informasi HIMATIF" />

    <AdminLayout title="Informasi" subtitle="Kelola artikel dan banner kegiatan yang tampil untuk pengguna.">
        <template #actions>
            <div class="d-flex flex-wrap gap-2">
                <Link :href="route('informasi')" class="admin-button secondary">Lihat halaman informasi →</Link>
                <button class="admin-button primary" type="button" @click="resetForm">Tulis artikel</button>
            </div>
        </template>

        <div class="admin-tabs" role="tablist" aria-label="Menu informasi">
            <button type="button" role="tab" :aria-selected="activeTab === 'artikel'" :class="{ active: activeTab === 'artikel' }" @click="activeTab = 'artikel'">Artikel</button>
            <button type="button" role="tab" :aria-selected="activeTab === 'banner'" :class="{ active: activeTab === 'banner' }" @click="activeTab = 'banner'">Banner kegiatan</button>
        </div>

        <div v-if="activeTab === 'artikel'" class="admin-grid" :class="{ 'form-closed': !showArticleForm }">
            <section class="admin-panel">
                <div class="admin-panel-heading"><div><h2>Artikel Formatif</h2><p>{{ articles.total ?? rows.length }} artikel tersimpan</p></div></div>
                <div class="admin-toolbar">
                    <label class="admin-search"><span class="visually-hidden">Cari artikel</span><input v-model="search" type="search" placeholder="Cari judul atau kategori" /></label>
                    <select v-model="statusFilter" class="admin-select" aria-label="Filter status artikel"><option value="semua">Semua status</option><option value="draft">Draf</option><option value="publish">Terbit</option></select>
                </div>
                <div v-if="rows.length" class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Artikel</th><th>Kategori</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            <tr v-for="article in rows" :key="article.formatif_id">
                                <td>
                                    <div class="admin-item-with-image">
                                        <img
                                            v-if="resolveStorageUrl(article.thumbnail_path)"
                                            :src="resolveStorageUrl(article.thumbnail_path)"
                                            :alt="`Sampul ${article.judul}`"
                                        />
                                        <div>
                                            <strong>{{ article.judul }}</strong>
                                            <small>{{ article.slug }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ article.kategori }}</td>
                                <td><span class="admin-status" :class="article.status === 'publish' ? 'status-success' : 'status-neutral'">{{ article.status === 'publish' ? 'Terbit' : 'Draf' }}</span></td>
                                <td class="admin-row-actions">
                                    <Link v-if="article.status === 'publish'" :href="route('informasi.show', article.formatif_id)" class="admin-text-button">Lihat</Link>
                                    <button class="admin-text-button" type="button" @click="editArticle(article)">Edit</button>
                                    <button class="admin-text-button danger" type="button" @click="deleteArticle(article)">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Belum ada artikel yang cocok.</strong><span>Buat artikel baru atau ubah pencarian.</span></div>
                <Pagination :links="articles.links || []" />
            </section>

            <AdminFormTransition>
            <aside v-if="showArticleForm" class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingId ? 'Edit artikel' : 'Artikel baru' }}</h2><p>Simpan sebagai draf atau langsung terbitkan.</p></div><button type="button" class="admin-text-button" aria-label="Tutup formulir artikel" @click="resetForm">Tutup</button></div>
                <form class="admin-form" @submit.prevent="saveArticle">
                    <label>Judul<input v-model="form.judul" required maxlength="255" /><small v-if="form.errors.judul" class="field-error">{{ form.errors.judul }}</small></label>
                    <label>Kategori<input v-model="form.kategori" required maxlength="255" /><small v-if="form.errors.kategori" class="field-error">{{ form.errors.kategori }}</small></label>
                    <label>Isi artikel<textarea v-model="form.text_konten" rows="8" required /><small v-if="form.errors.text_konten" class="field-error">{{ form.errors.text_konten }}</small></label>
                    <label>Gambar sampul<input ref="fileInput" type="file" accept="image/*" @input="form.thumbnail_path = $event.target.files[0] || null" /><small v-if="form.errors.thumbnail_path" class="field-error">{{ form.errors.thumbnail_path }}</small></label>
                    <label>Status<select v-model="form.status" required><option value="draft">Draf</option><option value="publish">Terbit</option></select><small v-if="form.errors.status" class="field-error">{{ form.errors.status }}</small></label>
                    <div class="admin-form-actions">
                        <button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Simpan artikel' }}</button>
                        <button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button>
                    </div>
                    <label>Status<select v-model="form.status" required><option value="draft">Draf</option><option value="publish">Terbit</option></select><small v-if="form.errors.status" class="field-error">{{ form.errors.status }}</small></label>
                    <label>Foto informasi<input type="file" accept="image/jpeg,image/png,image/webp" @change="handleImageChange" /><small v-if="form.errors.thumbnail_path" class="field-error">{{ form.errors.thumbnail_path }}</small><small>JPG, PNG, atau WebP; maksimal 2 MB.</small></label>
                    <img v-if="imagePreview" :src="imagePreview" alt="Pratinjau foto informasi" class="admin-upload-preview" />
                    <div class="admin-form-actions"><button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Simpan artikel' }}</button><button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button></div>
                </form>
            </aside>
            </AdminFormTransition>
        </div>

        <section v-else class="admin-panel">
            <div class="admin-panel-heading"><div><h2>Banner kegiatan terbaru</h2><p>Informasi acara yang ditampilkan kepada pengunjung halaman Informasi.</p></div><Link href="/admin/kegiatan" class="admin-button primary">Kelola kegiatan</Link></div>
            <div v-if="latestEvent" class="event-info-preview">
                <img v-if="latestEvent.gambar_kegiatan" :src="`/storage/${latestEvent.gambar_kegiatan}`" :alt="`Banner ${latestEvent.nama_kegiatan}`" />
                <div class="event-info-preview-copy"><span class="admin-status status-info">{{ latestEvent.status_kegiatan }}</span><h3>{{ latestEvent.nama_kegiatan }}</h3><p>{{ latestEvent.deskripsi_kegiatan }}</p></div>
                <div class="event-info-grid">
                    <div class="event-info-card"><span>Tanggal acara</span><strong>{{ formatDate(latestEvent.tanggal_pelaksanaan) }}</strong></div>
                    <div class="event-info-card"><span>Waktu pelaksanaan</span><strong>{{ latestEvent.waktu_pelaksanaan || 'Belum diatur' }}</strong></div>
                    <div class="event-info-card"><span>Lokasi kegiatan</span><strong>{{ latestEvent.lokasi_kegiatan || 'Belum diatur' }}</strong></div>
                    <div class="event-info-card"><span>Target sasaran</span><strong>{{ latestEvent.target_sasaran || 'Belum diatur' }}</strong></div>
                </div>
                <a v-if="latestEvent.tautan_pendaftaran" :href="latestEvent.tautan_pendaftaran" target="_blank" rel="noopener noreferrer" class="admin-button primary event-registration-link">Buka link pendaftaran</a>
            </div>
            <div v-else class="admin-empty"><strong>Belum ada kegiatan.</strong><span>Tambahkan kegiatan untuk menampilkan banner informasi.</span></div>
        </section>
    </AdminLayout>
</template>
