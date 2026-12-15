import { computed, ref, watch } from 'vue';

/**
 * Synchronize `.admin-grid.form-closed` collapse with the drawer's leave transition.
 *
 * @param {import('vue').Ref<boolean>} isOpen
 * @returns {{
 *   isClosing: import('vue').Ref<boolean>,
 *   isGridClosed: import('vue').ComputedRef<boolean>,
 *   onDrawerAfterLeave: () => void,
 * }}
 */
export function useAdminFormDrawer(isOpen) {
    const isClosing = ref(false);

    watch(
        isOpen,
        (open, wasOpen) => {
            if (open) {
                isClosing.value = false;
            } else if (wasOpen) {
                isClosing.value = true;
            }
        },
        { flush: 'sync' },
    );

    const onDrawerAfterLeave = () => {
        isClosing.value = false;
    };

    const isGridClosed = computed(() => !isOpen.value && !isClosing.value);

    return {
        isClosing,
        isGridClosed,
        onDrawerAfterLeave,
    };
}
