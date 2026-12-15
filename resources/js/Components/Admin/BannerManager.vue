<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminFormTransition from '@/Components/Admin/AdminFormTransition.vue';
import { useAdminFormDrawer } from '@/Components/Admin/useAdminFormDrawer';
import Pagination from '@/Components/Admin/Pagination.vue';
import { confirmAdminAction } from '@/Components/Admin/confirmAdminAction';
import { resolveStorageUrl } from '@/utils/storageUrl';

const props = defineProps({
    banners: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
});

const editingId = ref(null);
const showForm = ref(false);
const { isGridClosed, onDrawerAfterLeave } = useAdminFormDrawer(showForm);
const imagePreview = ref(null);
const form = useForm({
    title: '',
    description: '',
    button_label: '',
    button_url: '',
    is_active: false,
    image: null,
});

const rows = computed(() => props.banners.data || []);

const resetForm = () => {
    editingId.value = null;
    showForm.value = false;
    imagePreview.value = null;
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
};

const openCreateForm = () => {
    resetForm();
    showForm.value = true;
};

const editBanner = (banner) => {
    editingId.value = banner.id;
    showForm.value = true;
    form.clearErrors();
    form.title = banner.title;
    form.description = banner.description;
    form.button_label = banner.button_label || '';
    form.button_url = banner.button_url || '';
    form.is_active = banner.is_active;
    form.image = null;
    imagePreview.value = resolveStorageUrl(banner.image_path);
    document.querySelector('.admin-main')?.scrollTo({ top: 0, behavior: 'smooth' });
};

const handleImageChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.image = file;
    imagePreview.value = file ? URL.createObjectURL(file) : null;
};

const saveBanner = () => {
    const options = { preserveScroll: true, onSuccess: resetForm };
    form.transform((data) => {
        const payload = { ...data };

        if (editingId.value) {
            payload._method = 'put';
        }
        if (!data.image) {
            delete payload.image;
        }

        return payload;
    }).post(editingId.value ? `/admin/banner/${editingId.value}` : '/admin/banner', options);
};

const deleteBanner = async (banner) => {
    if (await confirmAdminAction({ title: 'Hapus banner?', message: `Banner “${banner.title}” akan dihapus.` })) {
        router.delete(`/admin/banner/${banner.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <div class="admin-grid" :class="{ 'form-closed': isGridClosed }">
            <section class="admin-panel">
                <div class="admin-panel-heading">
                    <div><h2>Daftar banner</h2><p>{{ banners.total ?? rows.length }} banner tersimpan · satu banner aktif ditampilkan ke pengguna</p></div>
                </div>
                <div class="d-flex justify-content-end mb-3">
                    <button class="admin-button primary" type="button" :aria-expanded="showForm" @click="showForm ? resetForm() : openCreateForm()">
                        {{ showForm ? 'Tutup formulir' : 'Tambah banner' }}
                    </button>
                </div>
                <div v-if="rows.length" class="admin-banner-list">
                    <article v-for="banner in rows" :key="banner.id" class="admin-banner-row">
                        <img :src="resolveStorageUrl(banner.image_path)" :alt="`Gambar ${banner.title}`" />
                        <div class="admin-banner-row__copy">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h3>{{ banner.title }}</h3>
                                <span class="admin-status" :class="banner.is_active ? 'status-success' : 'status-neutral'">{{ banner.is_active ? 'Tampil' : 'Disimpan' }}</span>
                            </div>
                            <p>{{ banner.description }}</p>
                            <small v-if="banner.button_label">Tombol: {{ banner.button_label }}</small>
                        </div>
                        <div class="admin-row-actions">
                            <button class="admin-text-button" type="button" @click="editBanner(banner)">Edit</button>
                            <button class="admin-text-button danger" type="button" @click="deleteBanner(banner)">Hapus</button>
                        </div>
                    </article>
                </div>
                <div v-else class="admin-empty"><strong>Belum ada banner utama.</strong><span>Tambahkan sorotan seperti pengumuman lomba atau pendaftaran.</span></div>
                <Pagination :links="banners.links || []" />
            </section>

            <AdminFormTransition @after-leave="onDrawerAfterLeave">
                <aside v-if="showForm" class="admin-panel admin-form-panel">
                    <div class="admin-panel-heading">
                        <div><h2>{{ editingId ? 'Edit banner' : 'Banner baru' }}</h2><p>Isi konten yang akan menjadi sorotan utama.</p></div>
                        <button type="button" class="admin-text-button" @click="resetForm">Tutup</button>
                    </div>
                    <form class="admin-form" @submit.prevent="saveBanner">
                        <label>Judul<input v-model="form.title" required maxlength="255" placeholder="Contoh: Pendaftaran Hackathon dibuka" /><small v-if="form.errors.title" class="field-error">{{ form.errors.title }}</small></label>
                        <label>Deskripsi<textarea v-model="form.description" required maxlength="5000" rows="4" placeholder="Ringkasan pengumuman yang ingin disorot."></textarea><small v-if="form.errors.description" class="field-error">{{ form.errors.description }}</small></label>
                        <label>Gambar banner<input type="file" accept="image/jpeg,image/png,image/webp" :required="!editingId" @change="handleImageChange" /><small v-if="form.errors.image" class="field-error">{{ form.errors.image }}</small><small>JPG, PNG, atau WebP; maksimal 5 MB.</small></label>
                        <img v-if="imagePreview" :src="imagePreview" alt="Pratinjau banner utama" class="admin-upload-preview" />
                        <div class="form-two-columns">
                            <label>Teks tombol<input v-model="form.button_label" maxlength="80" placeholder="Daftar sekarang" /><small v-if="form.errors.button_label" class="field-error">{{ form.errors.button_label }}</small></label>
                            <label>Link tombol<input v-model="form.button_url" type="url" maxlength="2048" placeholder="https://..." /><small v-if="form.errors.button_url" class="field-error">{{ form.errors.button_url }}</small></label>
                        </div>
                        <label class="admin-banner-active" :class="{ 'is-active': form.is_active }">
                            <input v-model="form.is_active" class="admin-banner-active__input" type="checkbox" />
                            <span class="admin-banner-active__check" aria-hidden="true">
                                <svg v-if="form.is_active" viewBox="0 0 20 20" fill="none">
                                    <path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <span class="admin-banner-active__copy">
                                <strong>{{ form.is_active ? 'Banner utama aktif' : 'Tampilkan sebagai banner utama' }}</strong>
                                <small>{{ form.is_active ? 'Banner ini akan ditampilkan sebagai sorotan utama.' : 'Mengaktifkan banner ini akan menggantikan banner utama yang sedang tampil.' }}</small>
                            </span>
                        </label>
                        <div class="admin-form-actions">
                            <button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : editingId ? 'Simpan perubahan' : 'Simpan banner' }}</button>
                            <button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button>
                        </div>
                    </form>
                </aside>
            </AdminFormTransition>
    </div>
</template>

<style scoped>
.admin-banner-list {
    display: grid;
    gap: 0;
}

.admin-banner-row {
    display: grid;
    grid-template-columns: minmax(120px, 190px) minmax(0, 1fr) auto;
    align-items: center;
    gap: 18px;
    padding: 18px 0;
    border-bottom: 1px solid #e8ece9;
}

.admin-banner-row:first-child {
    padding-top: 0;
}

.admin-banner-row:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.admin-banner-row > img {
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 10px;
    background: #f0f2f0;
    object-fit: cover;
}

.admin-banner-row__copy {
    min-width: 0;
}

.admin-banner-row h3 {
    margin: 0;
    color: #17211d;
    font-size: 15px;
    font-weight: 700;
}

.admin-banner-row p {
    display: -webkit-box;
    overflow: hidden;
    margin: 8px 0 4px;
    color: #66716c;
    font-size: 13px;
    line-height: 1.5;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.admin-banner-row small {
    color: #77817b;
}

.admin-banner-active {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px;
    border: 1px solid #dfe5e1;
    border-radius: 10px;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.admin-banner-active:hover {
    border-color: #f1a47b;
}

.admin-banner-active.is-active {
    border-color: #f6a37a;
    background: #fff7f2;
}

.admin-banner-active:focus-within {
    outline: 2px solid #c2410c;
    outline-offset: 2px;
}

.admin-banner-active__input {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    clip-path: inset(50%);
    white-space: nowrap;
}

.admin-banner-active__check {
    display: grid;
    width: 24px;
    height: 24px;
    flex: 0 0 24px;
    place-items: center;
    border: 1.5px solid #aeb9b2;
    border-radius: 6px;
    background: #fff;
    color: #fff;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.admin-banner-active.is-active .admin-banner-active__check {
    border-color: #f95700;
    background: #f95700;
}

.admin-banner-active__check svg {
    width: 17px;
    height: 17px;
}

.admin-banner-active__copy {
    display: grid;
    gap: 3px;
}

.admin-banner-active__copy strong {
    color: #25312b;
    font-size: 13px;
}

.admin-banner-active__copy small {
    color: #69756e;
    font-size: 12px;
    line-height: 1.4;
}

@media (max-width: 700px) {
    .admin-banner-row {
        grid-template-columns: 96px minmax(0, 1fr);
        align-items: start;
        gap: 12px;
    }

    .admin-banner-row__copy {
        grid-column: 2;
    }

    .admin-row-actions {
        grid-column: 2;
        justify-content: flex-start;
    }
}
</style>
