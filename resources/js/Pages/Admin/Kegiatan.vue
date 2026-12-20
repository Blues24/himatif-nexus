<script setup>
import { computed, nextTick, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminFormTransition from '@/Components/Admin/AdminFormTransition.vue';
import { useAdminFormDrawer } from '@/Components/Admin/useAdminFormDrawer';
import RichTextEditor from '@/Components/Admin/RichTextEditor.vue';
import { sanitizeRichText } from '@/Components/Admin/sanitizeRichText';
import { stripRichText } from '@/utils/formatifContent';
import { resolveStorageUrl } from '@/utils/storageUrl';
import { confirmAdminAction } from '@/Components/Admin/confirmAdminAction';

const props = defineProps({
    events: { type: Object, default: () => ({ data: [], links: [] }) },
});

const search = ref('');
const statusFilter = ref('semua');
const editingId = ref(null);
const showEventForm = ref(false);
const { isGridClosed, onDrawerAfterLeave } = useAdminFormDrawer(showEventForm);
const imagePreview = ref(null);
const fileInput = ref(null);
const form = useForm({
    nama_kegiatan: '',
    deskripsi_kegiatan: '',
    tanggal_pelaksanaan: '',
    waktu_pelaksanaan: '',
    lokasi_kegiatan: '',
    target_sasaran: '',
    tautan_pendaftaran: '',
    judul_dokumentasi: '',
    deskripsi_dokumentasi: '',
    tautan_dokumentasi: '',
    status_kegiatan: 'rencana',
    gambar_kegiatan: null,
    manfaat_luaran: [],
    sync_manfaat_luaran: true,
    tautan: [],
    sync_tautan: true,
});

const rows = computed(() => (props.events.data || []).filter((event) => {
    const matchesSearch = `${event.nama_kegiatan} ${stripRichText(event.deskripsi_kegiatan)}`
        .toLowerCase()
        .includes(search.value.toLowerCase());
    return matchesSearch && (statusFilter.value === 'semua' || event.status_kegiatan === statusFilter.value);
}));

const toInputDate = (date) => {
    if (!date) {
        return '';
    }
    const raw = String(date).trim();
    if (!raw.includes('T')) {
        return raw.slice(0, 10);
    }
    const parsed = new Date(raw);
    if (Number.isNaN(parsed.getTime())) {
        return raw.slice(0, 10);
    }
    const year = parsed.getFullYear();
    const month = String(parsed.getMonth() + 1).padStart(2, '0');
    const day = String(parsed.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

const formatDate = (date) => {
    const inputDate = toInputDate(date);
    return inputDate
        ? new Date(`${inputDate}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
        : 'Tanggal belum diatur';
};

const reindexLinks = () => {
    form.tautan.forEach((link, index) => {
        link.urutan = index;
    });
};

const resetForm = () => {
    editingId.value = null;
    showEventForm.value = false;
    imagePreview.value = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
    form.transform((data) => data);
    form.clearErrors();
    form.reset();
    form.manfaat_luaran = [];
    form.sync_manfaat_luaran = true;
    form.tautan = [];
    form.sync_tautan = true;
};

const openNewEventForm = () => {
    resetForm();
    showEventForm.value = true;
    nextTick(() => {
        const firstInput = document.querySelector('.admin-form-panel input, .admin-form-panel select, .admin-form-panel textarea');
        firstInput?.focus();
    });
};

const editEvent = (event) => {
    editingId.value = event.kegiatan_id;
    showEventForm.value = true;
    form.clearErrors();
    form.nama_kegiatan = event.nama_kegiatan;
    form.deskripsi_kegiatan = event.deskripsi_kegiatan;
    form.tanggal_pelaksanaan = toInputDate(event.tanggal_pelaksanaan);
    form.waktu_pelaksanaan = event.waktu_pelaksanaan || '';
    form.lokasi_kegiatan = event.lokasi_kegiatan || '';
    form.target_sasaran = event.target_sasaran || '';
    form.tautan_pendaftaran = event.tautan_pendaftaran || '';
    form.judul_dokumentasi = event.judul_dokumentasi || '';
    form.deskripsi_dokumentasi = event.deskripsi_dokumentasi || '';
    form.tautan_dokumentasi = event.tautan_dokumentasi || '';
    form.status_kegiatan = event.status_kegiatan;
    form.gambar_kegiatan = null;
    form.manfaat_luaran = Array.isArray(event.manfaat_luaran)
        ? event.manfaat_luaran.map((item) => String(item ?? ''))
        : [];
    form.sync_manfaat_luaran = true;

    // Populate tautan from event.tautan, or fallback to tautan_pendaftaran
    if (event.tautan && event.tautan.length > 0) {
        form.tautan = event.tautan.map(t => ({
            jenis: t.jenis,
            label: t.label,
            url: t.url,
            urutan: t.urutan,
        }));
    } else if (event.tautan_pendaftaran) {
        form.tautan = [{
            jenis: 'gform',
            label: 'Formulir Pendaftaran',
            url: event.tautan_pendaftaran,
            urutan: 0,
        }];
    }

    if (fileInput.value) {
        fileInput.value.value = '';
    }
    imagePreview.value = resolveStorageUrl(event.gambar_kegiatan);
    document.querySelector('.admin-main')?.scrollTo({ top: 0, behavior: 'smooth' });

    nextTick(() => {
        const firstInput = document.querySelector('.admin-form-panel input, .admin-form-panel select, .admin-form-panel textarea');
        firstInput?.focus();
    });
};

onMounted(() => {
    const editId = new URLSearchParams(window.location.search).get('edit');
    if (editId) {
        const target = (props.events.data || []).find((event) => String(event.kegiatan_id) === String(editId));
        if (target) {
            editEvent(target);
        }
    }
});

const handleImageChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.gambar_kegiatan = file;
    imagePreview.value = file ? URL.createObjectURL(file) : null;
};

const saveEvent = () => {
    form.deskripsi_kegiatan = sanitizeRichText(form.deskripsi_kegiatan);
    if (!stripRichText(form.deskripsi_kegiatan)) {
        form.setError('deskripsi_kegiatan', 'Deskripsi kegiatan wajib diisi.');
        return;
    }

    // Reindex before submission to ensure unique sequential urutan values
    form.manfaat_luaran = form.manfaat_luaran.map((item) => String(item ?? '').trim());
    reindexLinks();

    const options = { preserveScroll: true, onSuccess: resetForm };
    if (editingId.value) {
        form.transform((data) => {
            const payload = { ...data, _method: 'put' };

            if (!data.gambar_kegiatan) {
                delete payload.gambar_kegiatan;
            }

            return payload;
        })
            .post(`/kegiatan/${editingId.value}`, options);
        return;
    }
    form.post('/kegiatan', options);
};

const deleteEvent = async (event) => {
    if (await confirmAdminAction({ title: 'Hapus kegiatan?', message: `"${event.nama_kegiatan}" akan dihapus dari daftar kegiatan.` })) {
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

// Tautan helpers
const jenisLabels = {
    gform: 'Google Form (Pendaftaran)',
    gdrive: 'Google Drive (Dokumentasi)',
};

const addLink = () => {
    form.tautan.push({
        jenis: 'gform',
        label: '',
        url: '',
        urutan: 0,
    });
    reindexLinks();
};

const removeLink = (index) => {
    form.tautan.splice(index, 1);
    reindexLinks();
};

const moveLinkUp = (index) => {
    if (index === 0) return;
    const temp = form.tautan[index - 1];
    form.tautan[index - 1] = form.tautan[index];
    form.tautan[index] = temp;
    reindexLinks();
};

const moveLinkDown = (index) => {
    if (index >= form.tautan.length - 1) return;
    const temp = form.tautan[index + 1];
    form.tautan[index + 1] = form.tautan[index];
    form.tautan[index] = temp;
    reindexLinks();
};

// Manfaat & luaran helpers
const addBenefit = () => {
    if (form.manfaat_luaran.length >= 20) {
        return;
    }
    form.manfaat_luaran.push('');
    nextTick(() => {
        const inputs = document.querySelectorAll('.benefit-item input');
        inputs[inputs.length - 1]?.focus();
    });
};

const removeBenefit = (index) => {
    form.manfaat_luaran.splice(index, 1);
};

const moveBenefitUp = (index) => {
    if (index === 0) return;
    const temp = form.manfaat_luaran[index - 1];
    form.manfaat_luaran[index - 1] = form.manfaat_luaran[index];
    form.manfaat_luaran[index] = temp;
};

const moveBenefitDown = (index) => {
    if (index >= form.manfaat_luaran.length - 1) return;
    const temp = form.manfaat_luaran[index + 1];
    form.manfaat_luaran[index + 1] = form.manfaat_luaran[index];
    form.manfaat_luaran[index] = temp;
};
</script>

<template>
    <Head title="Kegiatan" />

    <AdminLayout title="Kegiatan" subtitle="Atur agenda yang akan dilihat pengguna di halaman kegiatan.">
        <template #actions>
            <div class="d-flex flex-wrap gap-2">
                <Link :href="route('kegiatan.index')" class="admin-button secondary">Lihat Kegiatan</Link>
                <button class="admin-button primary" type="button" :aria-expanded="showEventForm" @click="showEventForm ? resetForm() : openNewEventForm()">{{ showEventForm ? 'Tutup formulir' : 'Tambah kegiatan' }}</button>
            </div>
        </template>

        <div class="admin-grid" :class="{ 'form-closed': isGridClosed }">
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
                                <td><div class="admin-item-with-image"><img v-if="resolveStorageUrl(event.gambar_kegiatan)" :src="resolveStorageUrl(event.gambar_kegiatan)" :alt="`Foto ${event.nama_kegiatan}`" /><span><strong>{{ event.nama_kegiatan }}</strong><small>{{ stripRichText(event.deskripsi_kegiatan) }}</small></span></div></td>
                                <td>{{ formatDate(event.tanggal_pelaksanaan) }}</td>
                                <td><span class="admin-status" :class="statusClass(event.status_kegiatan)">{{ statusLabel(event.status_kegiatan) }}</span></td>
                                <td class="admin-row-actions"><Link :href="route('kegiatan.show', event.kegiatan_id)" class="admin-text-button">Lihat</Link><button class="admin-text-button" type="button" @click="editEvent(event)">Edit</button><button class="admin-text-button danger" type="button" @click="deleteEvent(event)">Hapus</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Belum ada kegiatan yang cocok.</strong><span>Atur filter atau tambahkan kegiatan baru.</span></div>
                <Pagination :links="events.links || []" />
            </section>

            <AdminFormTransition @after-leave="onDrawerAfterLeave">
            <aside v-if="showEventForm" class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingId ? 'Edit kegiatan' : 'Kegiatan baru' }}</h2><p>Nama, tanggal, deskripsi, tautan Google Form & Drive, dan status tampil di halaman publik.</p></div><button type="button" class="admin-text-button" aria-label="Tutup formulir kegiatan" @click="resetForm">Tutup</button></div>
                <form class="admin-form" @submit.prevent="saveEvent">
                    <label>Nama kegiatan<input v-model="form.nama_kegiatan" required maxlength="255" /><small v-if="form.errors.nama_kegiatan" class="field-error">{{ form.errors.nama_kegiatan }}</small></label>
                    <RichTextEditor id="event-description" v-model="form.deskripsi_kegiatan" label="Deskripsi" placeholder="Jelaskan kegiatan..." :error="form.errors.deskripsi_kegiatan" />
                    <label>Tanggal pelaksanaan<input v-model="form.tanggal_pelaksanaan" type="date" required /><small v-if="form.errors.tanggal_pelaksanaan" class="field-error">{{ form.errors.tanggal_pelaksanaan }}</small></label>
                    <div class="form-two-columns">
                        <label>Waktu pelaksanaan<input v-model="form.waktu_pelaksanaan" type="text" maxlength="100" placeholder="08:00 - Selesai WIB" /><small v-if="form.errors.waktu_pelaksanaan" class="field-error">{{ form.errors.waktu_pelaksanaan }}</small></label>
                        <label>Target sasaran<input v-model="form.target_sasaran" type="text" maxlength="255" placeholder="Mahasiswa Teknik Informatika" /><small v-if="form.errors.target_sasaran" class="field-error">{{ form.errors.target_sasaran }}</small></label>
                    </div>
                    <label>Lokasi kegiatan<input v-model="form.lokasi_kegiatan" type="text" maxlength="255" placeholder="Kampus POLINDRA" /><small v-if="form.errors.lokasi_kegiatan" class="field-error">{{ form.errors.lokasi_kegiatan }}</small></label>

                    <!-- Manfaat & Target Luaran Program -->
                    <div class="tautan-section">
                        <div class="section-header">
                            <div>
                                <h3>Manfaat &amp; Target Luaran Program</h3>
                                <p class="section-hint">Opsional. Jika dikosongkan, halaman publik menampilkan poin standar program.</p>
                            </div>
                            <button type="button" class="admin-text-button" :disabled="form.manfaat_luaran.length >= 20" @click="addBenefit">
                                + Tambah poin
                            </button>
                        </div>
                        <small v-if="form.errors.manfaat_luaran" class="field-error">{{ form.errors.manfaat_luaran }}</small>

                        <div v-if="form.manfaat_luaran.length > 0" class="tautan-list">
                            <div v-for="(_, idx) in form.manfaat_luaran" :key="idx" class="benefit-row">
                                <div class="benefit-item">
                                    <input
                                        v-model="form.manfaat_luaran[idx]"
                                        type="text"
                                        required
                                        maxlength="255"
                                        :aria-label="`Manfaat dan luaran ke-${idx + 1}`"
                                        placeholder="Contoh: E-Sertifikat dan dokumentasi resmi kegiatan"
                                    />
                                    <div class="tautan-actions">
                                        <button type="button" class="admin-text-button" :aria-label="`Geser poin ${idx + 1} ke atas`" :disabled="idx === 0" @click="moveBenefitUp(idx)">↑</button>
                                        <button type="button" class="admin-text-button" :aria-label="`Geser poin ${idx + 1} ke bawah`" :disabled="idx === form.manfaat_luaran.length - 1" @click="moveBenefitDown(idx)">↓</button>
                                        <button type="button" class="admin-text-button danger" :aria-label="`Hapus poin ${idx + 1}`" @click="removeBenefit(idx)">×</button>
                                    </div>
                                </div>
                                <small v-if="form.errors[`manfaat_luaran.${idx}`]" class="field-error">{{ form.errors[`manfaat_luaran.${idx}`] }}</small>
                            </div>
                        </div>

                        <div v-else class="tautan-empty">
                            <p class="text-slate-500 text-sm">Belum ada poin manfaat &amp; luaran. Tambahkan poin agar tampil khusus untuk kegiatan ini.</p>
                        </div>
                    </div>

                    <!-- Tautan Google Form & Google Drive -->
                    <div class="tautan-section">
                        <div class="section-header">
                            <h3>Tautan Google Form & Drive</h3>
                            <button type="button" class="admin-text-button" @click="addLink">
                                + Tambah tautan
                            </button>
                        </div>

                        <div v-if="form.tautan.length > 0" class="tautan-list">
                            <div v-for="(tautan, idx) in form.tautan" :key="idx" class="tautan-item">
                                <select v-model="tautan.jenis">
                                    <option value="gform">Google Form (Pendaftaran)</option>
                                    <option value="gdrive">Google Drive (Dokumentasi)</option>
                                </select>
                                <small v-if="form.errors[`tautan.${idx}.jenis`]" class="field-error">{{ form.errors[`tautan.${idx}.jenis`] }}</small>

                                <input
                                    v-model="tautan.label"
                                    type="text"
                                    maxlength="120"
                                    placeholder="Label tautan"
                                />
                                <small v-if="form.errors[`tautan.${idx}.label`]" class="field-error">{{ form.errors[`tautan.${idx}.label`] }}</small>

                                <input
                                    v-model="tautan.url"
                                    type="url"
                                    maxlength="2048"
                                    placeholder="https://..."
                                />
                                <small v-if="form.errors[`tautan.${idx}.url`]" class="field-error">{{ form.errors[`tautan.${idx}.url`] }}</small>

                                <div class="tautan-actions">
                                    <button type="button" class="admin-text-button" @click="moveLinkUp(idx)" :disabled="idx === 0">↑</button>
                                    <button type="button" class="admin-text-button" @click="moveLinkDown(idx)" :disabled="idx === form.tautan.length - 1">↓</button>
                                    <button type="button" class="admin-text-button danger" @click="removeLink(idx)">×</button>
                                </div>
                            </div>
                        </div>

                        <div v-if="form.tautan.length === 0" class="tautan-empty">
                            <p class="text-slate-500 text-sm">Belum ada tautan. Tambahkan tautan untuk formulir pendaftaran atau dokumentasi.</p>
                        </div>
                    </div>

                    <label>Foto kegiatan<input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" @change="handleImageChange" /><small v-if="form.errors.gambar_kegiatan" class="field-error">{{ form.errors.gambar_kegiatan }}</small><small>JPG, PNG, atau WebP; maksimal 2 MB.</small></label>
                    <img v-if="imagePreview" :src="imagePreview" alt="Pratinjau foto kegiatan" class="admin-upload-preview" />
                    <label>Status
                        <select v-model="form.status_kegiatan" required>
                            <option value="rencana">Rencana</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                        <small v-if="form.errors.status_kegiatan" class="field-error">{{ form.errors.status_kegiatan }}</small>
                    </label>
                    <div class="admin-form-actions">
                        <button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Simpan kegiatan' }}</button>
                        <button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button>
                    </div>
                </form>
            </aside>
            </AdminFormTransition>
        </div>
    </AdminLayout>
</template>

<style scoped>
.tautan-section {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #e5e7eb;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.section-header h3 {
    margin: 0;
    color: #0f172a;
    font-size: 1rem;
    font-weight: 600;
}

.tautan-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.tautan-item {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr) 120px 200px 1fr);
    gap: 0.5rem;
    align-items: center;
    padding: 0.75rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    background: #f9fafb;
}

.tautan-item select {
    width: 100%;
}

.tautan-item input {
    width: 100%;
}

.tautan-actions {
    display: flex;
    gap: 0.25rem;
}

.tautan-empty {
    text-align: center;
    padding: 1rem;
    background: #f3f4f6;
    border-radius: 0.5rem;
}

.section-hint {
    margin: 0.2rem 0 0;
    color: #64748b;
    font-size: 0.78rem;
}

.benefit-row {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.benefit-item {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 0.5rem;
    align-items: center;
    padding: 0.65rem 0.75rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    background: #f9fafb;
}

.benefit-item input {
    width: 100%;
    min-width: 0;
}
</style>