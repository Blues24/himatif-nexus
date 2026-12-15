<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminFormTransition from '@/Components/Admin/AdminFormTransition.vue';
import { useAdminFormDrawer } from '@/Components/Admin/useAdminFormDrawer';
import { confirmAdminAction } from '@/Components/Admin/confirmAdminAction';

const props = defineProps({
    users: { type: Object, default: () => ({ data: [], links: [] }) },
    roles: { type: Array, default: () => [] },
});

const page = usePage();
const search = ref('');
const editingId = ref(null);
const showUserForm = ref(false);
const { isGridClosed, onDrawerAfterLeave } = useAdminFormDrawer(showUserForm);
const form = useForm({
    nama: '',
    email: '',
    role_id: '',
    password: '',
    password_confirmation: '',
});

const rows = computed(() => (props.users.data || []).filter((user) =>
    `${user.nama} ${user.email}`.toLowerCase().includes(search.value.toLowerCase())
));

const roleLabel = (name) => ({
    'Danus Shop': 'Danus',
    Portal: 'Manset',
}[name] || name);

const resetForm = () => {
    editingId.value = null;
    showUserForm.value = false;
    form.clearErrors();
    form.reset();
};

const openNewUserForm = () => {
    resetForm();
    showUserForm.value = true;
};

const editUser = (user) => {
    editingId.value = user.user_uuid;
    showUserForm.value = true;
    form.clearErrors();
    form.nama = user.nama;
    form.email = user.email;
    form.role_id = user.role_id;
    form.password = '';
    form.password_confirmation = '';
    document.querySelector('.admin-main')?.scrollTo({ top: 0, behavior: 'smooth' });
};

const saveUser = () => {
    const options = { preserveScroll: true, onSuccess: resetForm };
    if (editingId.value) {
        form.put(`/admin/hak-akses/${editingId.value}`, options);
        return;
    }
    form.post('/admin/hak-akses', options);
};

const deleteUser = async (user) => {
    if (user.user_uuid === page.props.auth?.user?.user_uuid) return;
    if (await confirmAdminAction({ title: 'Hapus akun?', message: `Akun ${user.nama} akan dihapus.` })) {
        router.delete(`/admin/hak-akses/${user.user_uuid}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Kelola Akun" />

    <AdminLayout title="Kelola Akun" subtitle="Kelola akun dan tentukan menu yang dapat diakses setiap pengurus.">
        <template #actions><button class="admin-button primary" type="button" :aria-expanded="showUserForm" @click="showUserForm ? resetForm() : openNewUserForm()">{{ showUserForm ? 'Tutup formulir' : 'Tambah akun' }}</button></template>

        <div class="admin-grid" :class="{ 'form-closed': isGridClosed }">
            <section class="admin-panel">
                <div class="admin-panel-heading"><div><h2>Akun pengurus</h2><p>{{ users.total ?? rows.length }} akun terdaftar</p></div></div>
                <div class="admin-toolbar"><label class="admin-search"><span class="visually-hidden">Cari pengguna</span><input v-model="search" type="search" placeholder="Cari nama atau email" /></label></div>
                <div v-if="rows.length" class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Pengguna</th><th>Role</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            <tr v-for="user in rows" :key="user.user_uuid">
                                <td><strong>{{ user.nama }}</strong><small>{{ user.email }}</small></td>
                                <td><span class="admin-status status-info">{{ roleLabel(user.role?.nama_role || 'Tanpa role') }}</span></td>
                                <td class="admin-row-actions"><button class="admin-text-button" type="button" @click="editUser(user)">Edit</button><button class="admin-text-button danger" type="button" :disabled="user.user_uuid === page.props.auth?.user?.user_uuid" @click="deleteUser(user)">Hapus</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="admin-empty"><strong>Tidak ada akun yang cocok.</strong><span>Ubah pencarian atau tambahkan akun baru.</span></div>
                <Pagination :links="users.links || []" />
            </section>

            <AdminFormTransition @after-leave="onDrawerAfterLeave">
            <aside v-if="showUserForm" class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><h2>{{ editingId ? 'Edit akun' : 'Buat akun' }}</h2><p>Role menentukan kelompok menu pada panel admin.</p></div><button type="button" class="admin-text-button" aria-label="Tutup formulir akun" @click="resetForm">Tutup</button></div>
                <form class="admin-form" @submit.prevent="saveUser">
                    <label>Nama<input v-model="form.nama" required maxlength="255" /><small v-if="form.errors.nama" class="field-error">{{ form.errors.nama }}</small></label>
                    <label>Email<input v-model="form.email" type="email" required /><small v-if="form.errors.email" class="field-error">{{ form.errors.email }}</small></label>
                    <label>Role<select v-model="form.role_id" required><option value="" disabled>Pilih role</option><option v-for="role in roles" :key="role.role_id" :value="role.role_id">{{ roleLabel(role.nama_role) }}</option></select><small v-if="form.errors.role_id" class="field-error">{{ form.errors.role_id }}</small></label>
                    <label>{{ editingId ? 'Password baru (opsional)' : 'Password' }}<input v-model="form.password" type="password" :required="!editingId" autocomplete="new-password" /><small v-if="form.errors.password" class="field-error">{{ form.errors.password }}</small></label>
                    <label>Konfirmasi password<input v-model="form.password_confirmation" type="password" :required="!editingId && Boolean(form.password)" autocomplete="new-password" /><small v-if="form.errors.password_confirmation" class="field-error">{{ form.errors.password_confirmation }}</small></label>
                    <p v-if="form.errors.user" class="field-error">{{ form.errors.user }}</p>
                    <div class="admin-form-actions"><button class="admin-button primary" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : editingId ? 'Simpan perubahan' : 'Buat akun' }}</button><button v-if="editingId" class="admin-button secondary" type="button" @click="resetForm">Batal</button></div>
                </form>
            </aside>
            </AdminFormTransition>
        </div>
    </AdminLayout>
</template>
