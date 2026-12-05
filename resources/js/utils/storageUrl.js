/**
 * Resolve a stored file path or URL into a browser-accessible image src.
 *
 * @param {string | null | undefined} path
 * @returns {string | null}
 */
export function resolveStorageUrl(path) {
    if (!path || typeof path !== "string") {
        return null;
    }

    const trimmed = path.trim();
    if (!trimmed) {
        return null;
    }

    if (
        trimmed.startsWith("http://") ||
        trimmed.startsWith("https://") ||
        trimmed.startsWith("data:") ||
        trimmed.startsWith("blob:") ||
        trimmed.startsWith("/")
    ) {
        return trimmed;
    }

    return `/storage/${trimmed.replace(/^\/+/, "")}`;
}
