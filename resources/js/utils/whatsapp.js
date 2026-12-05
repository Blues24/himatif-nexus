/**
 * Normalize an Indonesian phone number string into WhatsApp wa.me digits (62...).
 *
 * @param {string | null | undefined} value
 * @param {string} fallback
 * @returns {string}
 */
export function normalizeWhatsappNumber(value, fallback = "") {
    const digits = String(value || "").replace(/\D/g, "");
    if (!digits) {
        return fallback;
    }

    if (digits.startsWith("0")) {
        return `62${digits.slice(1)}`;
    }

    return digits;
}
