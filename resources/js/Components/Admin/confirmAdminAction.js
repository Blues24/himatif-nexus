export function confirmAdminAction({
    title = 'Konfirmasi tindakan',
    message,
    confirmLabel = 'Ya, lanjutkan',
    tone = 'danger',
}) {
    return new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('admin-confirm', {
            detail: { title, message, confirmLabel, tone, resolve },
        }));
    });
}
