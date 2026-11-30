<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useAdminRole } from '@/Components/Admin/useAdminRole';

const { page, userRole, canPreviewOtherRoles, withRoleQuery } = useAdminRole();
const props = defineProps({ mobileOpen: { type: Boolean, default: false } });
const emit = defineEmits(['close']);

const closeAfterNavigation = (event) => {
  if (event.target.closest('a, .logout-btn')) {
    emit('close');
  }
};

const user = computed(() => page.props.auth?.user || {
  nama: 'Admin BPH',
});

const roleInitials = {
  bph: 'AB',
  manset: 'MS',
  danus: 'DN',
  infokom: 'IK',
};

const userInitials = computed(() => roleInitials[userRole.value] || 'AB');

const roleLabels = {
  bph: 'Akses penuh',
  infokom: 'Kegiatan & Informasi',
  danus: 'Penjualan (Shop)',
  manset: 'Penyewaan & Inventaris',
};

const roleNames = {
  bph: 'Admin BPH',
  infokom: 'Admin Infokom',
  danus: 'Admin Danus',
  manset: 'Admin Manset',
};

const roleName = computed(() => {
  if (userRole.value !== 'bph') {
    return roleNames[userRole.value];
  }
  return user.value?.nama || roleNames.bph;
});

const roleLabel = computed(() => roleLabels[userRole.value] || 'Pengurus');

const kelolaMenus = [
  {
    name: 'Penjualan',
    href: '/admin/penjualan',
    matchPaths: ['/admin/penjualan', '/admin/shop'],
    roles: ['bph', 'danus'],
    iconPaths: [
      'M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z',
      'M3 6h18',
      'M16 10a4 4 0 0 1-8 0',
    ],
  },
  {
    name: 'Kegiatan',
    href: '/admin/kegiatan',
    matchPaths: ['/admin/kegiatan'],
    roles: ['bph', 'infokom'],
    iconPaths: [
      'M19 4H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z',
      'M16 2v4',
      'M8 2v4',
      'M3 10h18',
    ],
  },
  {
    name: 'Informasi',
    href: '/admin/informasi',
    matchPaths: ['/admin/informasi', '/admin/formatif'],
    roles: ['bph', 'infokom'],
    iconPaths: [
      'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z',
      'M14 2v6h6',
      'M16 13H8',
      'M16 17H8',
      'M10 9H8',
    ],
  },
  {
    name: 'Penyewaan',
    href: '/admin/penyewaan',
    matchPaths: ['/admin/penyewaan', '/admin/inventaris'],
    roles: ['bph', 'manset'],
    iconPaths: [
      'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z',
      'M3.27 6.96L12 12.01l8.73-5.05',
      'M12 22.08V12',
    ],
  },
];

const allowedKelola = computed(() =>
  kelolaMenus.filter((item) => item.roles.includes(userRole.value))
);

const currentPath = computed(() => page.url.split('?')[0]);

const isMenuActive = (paths) =>
  paths.some((path) => currentPath.value.startsWith(path));

const switchPreviewRole = (event) => {
  const selected = event.target.value;
  const targetPath = selected === 'bph' ? '/admin/dashboard' : `/admin/dashboard?role=${selected}`;
  router.visit(targetPath);
};
</script>

<template>
  <aside id="admin-sidebar" class="admin-sidebar" :class="{ 'is-mobile-open': props.mobileOpen }" @click="closeAfterNavigation">
    <div>
      <!-- Brand HIMATIF with Logo -->
      <div class="d-flex align-items-center gap-3 px-2 mb-4">
        <img
          src="/images/logo-himatif.png"
          alt="HIMATIF"
          class="brand-logo"
        />
        <div>
          <div class="fw-bold text-white lh-sm" style="font-size: 15px; letter-spacing: 0.3px;">
            HIMATIF
          </div>
          <div style="font-size: 12px; color: #8A99AD;">
            Panel Admin
          </div>
        </div>
      </div>

      <!-- Menu Dashboard -->
      <div class="mb-3">
        <Link
          :href="withRoleQuery('/admin/dashboard')"
          class="sidebar-link"
          :class="{ active: isMenuActive(['/admin/dashboard']) }"
        >
          <div class="d-flex align-items-center gap-2">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7" rx="1"></rect>
              <rect x="14" y="3" width="7" height="7" rx="1"></rect>
              <rect x="14" y="14" width="7" height="7" rx="1"></rect>
              <rect x="3" y="14" width="7" height="7" rx="1"></rect>
            </svg>
            <span>Dashboard</span>
          </div>
        </Link>
      </div>

      <!-- Grup KELOLA (Dipisah per Role) -->
      <div v-if="allowedKelola.length > 0" class="mb-3">
        <div class="sidebar-section-label">KELOLA</div>
        <div class="d-flex flex-column gap-1">
          <Link
            v-for="item in allowedKelola"
            :key="item.href"
            :href="withRoleQuery(item.href)"
            class="sidebar-link"
            :class="{ active: isMenuActive(item.matchPaths) }"
          >
            <div class="d-flex align-items-center gap-2">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path v-for="(d, i) in item.iconPaths" :key="i" :d="d"></path>
              </svg>
              <span>{{ item.name }}</span>
            </div>
          </Link>
        </div>
      </div>

      <!-- Grup PENGATURAN (Khusus BPH) -->
      <div v-if="userRole === 'bph'" class="mb-3">
        <div class="sidebar-section-label">PENGATURAN</div>
        <Link
          :href="withRoleQuery('/admin/hak-akses')"
          class="sidebar-link"
          :class="{ active: isMenuActive(['/admin/hak-akses']) }"
        >
          <div class="d-flex align-items-center gap-2">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span>Hak Akses</span>
          </div>
        </Link>
      </div>

      <!-- Pratinjau Role (Hanya muncul untuk BPH) -->
      <div v-if="canPreviewOtherRoles" class="px-2 mt-4">
        <label class="sidebar-section-label px-0 d-block">PRATINJAU ROLE</label>
        <select
          :value="userRole"
          class="role-preview-select"
          @change="switchPreviewRole"
        >
          <option value="bph">BPH (All Fitur)</option>
          <option value="infokom">Infokom (Kegiatan &amp; Info)</option>
          <option value="danus">Danus (Penjualan)</option>
          <option value="manset">Manset (Penyewaan)</option>
        </select>
      </div>
    </div>

    <div>
      <!-- Link Kembali ke Halaman User -->
      <div class="mb-3">
        <Link href="/" class="sidebar-link">
          <div class="d-flex align-items-center gap-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Halaman Utama User</span>
          </div>
        </Link>
      </div>

      <!-- Footer Profil User -->
      <div class="sidebar-footer d-flex align-items-center justify-content-between pt-3 px-2">
        <div class="d-flex align-items-center gap-2">
          <div class="avatar-circle d-flex align-items-center justify-content-center fw-bold text-white">
            {{ userInitials }}
          </div>
          <div>
            <div class="fw-semibold text-white lh-sm" style="font-size: 13px;">
              {{ roleName }}
            </div>
            <div style="font-size: 11px; color: #8A99AD;">
              {{ roleLabel }}
            </div>
          </div>
        </div>

        <Link
          href="/logout"
          method="post"
          as="button"
          class="logout-btn d-flex align-items-center justify-content-center"
          title="Keluar"
        >
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
        </Link>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.brand-logo {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  object-fit: contain;
}

.sidebar-section-label {
  font-size: 11px;
  font-weight: 600;
  color: #6C7D93;
  letter-spacing: 0.8px;
  padding: 8px 12px 6px;
}

.sidebar-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  border-radius: 8px;
  color: #B0BCCD;
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 500;
  transition: all 0.15s ease;
}

.sidebar-link:hover {
  background-color: rgba(255, 255, 255, 0.06);
  color: #FFFFFF;
}

.sidebar-link.active {
  background-color: #0F765E;
  color: #FFFFFF;
  font-weight: 600;
}

.role-preview-select {
  width: 100%;
  background-color: #192A36;
  color: #E2E8F0;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 8px;
  padding: 7px 10px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
}

.role-preview-select:focus {
  outline: none;
  border-color: #0F765E;
}

.sidebar-footer {
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.avatar-circle {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background-color: #243442;
  font-size: 12px;
}

.logout-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: transparent;
  color: #9FB0C6;
  transition: all 0.15s ease;
}

.logout-btn:hover {
  background-color: rgba(255, 255, 255, 0.08);
  color: #FFFFFF;
}
</style>
