import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const VALID_ROLES = ['bph', 'infokom', 'danus', 'manset'];

/**
 * Resolve active admin role from authenticated user props,
 * allowing BPH users to preview division views via ?role=.
 */
export function useAdminRole() {
  const page = usePage();

  const authRole = computed(() => {
    const slug = page.props.auth?.user?.role_slug;
    if (slug && VALID_ROLES.includes(slug)) {
      return slug;
    }

    const raw = String(
      page.props.auth?.user?.role_name ||
        page.props.auth?.user?.role?.nama_role ||
        (typeof page.props.auth?.user?.role === 'string' ? page.props.auth.user.role : '')
    )
      .toLowerCase()
      .trim();

    if (raw === 'bph' || raw === 'admin') return 'bph';
    if (raw === 'infokom') return 'infokom';
    if (raw === 'danus' || raw === 'danus shop') return 'danus';
    if (raw === 'manset' || raw === 'portal') return 'manset';

    return 'bph';
  });

  const queryPreviewRole = computed(() => {
    if (typeof window === 'undefined') return null;
    const params = new URLSearchParams(window.location.search);
    const r = params.get('role')?.toLowerCase().trim();
    if (r && VALID_ROLES.includes(r)) {
      return r;
    }
    return null;
  });

  const canPreviewOtherRoles = computed(() => {
    return !page.props.auth?.user || authRole.value === 'bph';
  });

  const userRole = computed(() => {
    if (canPreviewOtherRoles.value && queryPreviewRole.value) {
      return queryPreviewRole.value;
    }
    return authRole.value;
  });

  const withRoleQuery = (href) => {
    if (canPreviewOtherRoles.value && queryPreviewRole.value) {
      const separator = href.includes('?') ? '&' : '?';
      return `${href}${separator}role=${queryPreviewRole.value}`;
    }
    return href;
  };

  return {
    page,
    authRole,
    userRole,
    queryPreviewRole,
    canPreviewOtherRoles,
    withRoleQuery,
  };
}
