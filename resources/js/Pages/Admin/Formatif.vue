<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';

const props = defineProps({
    articles: { type: Object, default: () => ({ data: [], links: [] }) },
});

const search = ref('');
const statusFilter = ref('semua');
const editingId = ref(null);
const form = useForm({
    judul: '',
    kategori: '',
    text_konten: '',
    status: 'draft',
    thumbnail_path: null,
});

const rows = computed(() => (props.articles.data || []).filter((article) => {
    const matchesSearch = `${article.judul} ${article.kategori}`
        .toLowerCase()
        .includes(search.value.toLowerCase());
    return matchesSearch && (statusFilter.value === 'semua' || article.status === statusFilter.value);
}));

const contentToText = (content) => {
    if (typeof content !== 'string') return JSON.stringify(content ?? {}, null, 2);
    try {
        const decoded = JSON.parse(content);
        return typeof decoded === 'string' ? decoded : JSON.stringify(decoded, null, 2);
    } catch {
        return content;
    }
};

const resetForm = () => {
    editingId.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const editArticle = (article) => {
    editingId.value = article.formatif_id;
    form.clearErrors();
    form.judul = article.judul;
    form.kategori = article.kategori;
    form.text_konten = contentToText(article.text_konten);
    form.status = article.status;
    form.thumbnail_path = null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const saveArticle = () => {
    const url = editingId.value ? `/formatif/${editingId.value}` : '/formatif';
    form.transform((data) => ({
        ...data,
        text_konten: JSON.stringify(data.text_konten),
        ...(editingId.value ? { _method: 'patch' } : {}),
    })).post(url, {
        preserveScroll: true,
        onSuccess: resetForm,
    });
};

const deleteArticle = (article) => {
    if (window.confirm(`Hapus artikel “${article.judul}”?`)) {
        router.delete(`/formatif/${article.formatif_id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Informasi Formatif" />

    <AdminLayout title="Informasi" subtitle="Tulis dan terbitkan artikel yang dibaca pengguna di Formatif.">
        <template #actions>
            <button class="admin-button primary" type="button" @click="resetForm">Tulis artikel</button>
        </template>

        <div class="admin-grid">
            <section class="admin-panel">
                <div class="admin-panel-heading"><div><h2>Artikel Formatif</h2><p>{{ articles.total ?? rows.length }} artikel tersimpan</p></div></div>
                <div class="admin-toolbar">
                    <label class="admin-search"><span class="visually-hidden">Cari artikel</span><input v-model="search" type="search" placeholder="Cari judul atau kategori" /></label>
                    <select v-model="statusFilter" class="admin-select" aria-label="Filter status artikel">
                        <option value="semua">Semua status</option>
                        <option value="draft">Draf</option>
                        <option value="publish">Terbit</option>
                    </select>
                </div>
                <div v-if="rows.length" class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Artikel</th><th>Kategori</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            <tr v-for="article in rows" :key="article.formatif_id">
                                <td><strong>{{ article.judul }}</strong><small>{{ article.slug }}</small></td>
                                <td>{{ article.kategori }}</td>
                                <td><span class="admin-status" :class="article.status === 'publish' ? 'status-success' : 'status-neutral'">{{ article.status === 'publish' ? 'Terbit' : 'Draf' }}</span></td>
                                <td class="admin-row-actions"><button class="admin-text-button" type="button" @click="editArticle(article)">Edit</button><button class="admin-text-button danger" type="button" @click="deleteArticle(article)">Hapus</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Belum ada artikel yang cocok.</strong><span>Buat artikel baru atau ubah pencarian.</span></div>
                <Pagination :links="articles.links || []" />
            </section>

            <aside class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingId ? 'Edit artikel' : 'Artikel baru' }}</h2><p>Simpan sebagai draf atau langsung terbitkan.</p></div></div>
                <form class="admin-form" @submit.prevent="saveArticle">
                    <label>Judul<input v-model="form.judul" required maxlength="255" /><small v-if="form.errors.judul" class="field-error">{{ form.errors.judul }}</small></label>
                    <label>Kategori<input v-model="form.kategori" required maxlength="255" /><small v-if="form.errors.kategori" class="field-error">{{ form.errors.kategori }}</small></label>
                    <label>Isi artikel<textarea v-model="form.text_konten" rows="8" required /><small v-if="form.errors.text_konten" class="field-error">{{ form.errors.text_konten }}</small></label>
                    <label>Gambar sampul<input type="file" accept="image/*" @input="form.thumbnail_path = $event.target.files[0] || null" /><small v-if="form.errors.thumbnail_path" class="field-error">{{ form.errors.thumbnail_path }}</small></label>
                    <label>Status<select v-model="form.status" required><option value="draft">Draf</option><option value="publish">Terbit</option></select><small v-if="form.errors.status" class="field-error">{{ form.errors.status }}</small></label>
                    <div class="admin-form-actions">
                        <button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Simpan artikel' }}</button>
                        <button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button>
                    </div>
                </form>
            </aside>
        </div>
    </AdminLayout>
</template>
