/**
 * Parse stored Formatif text_konten (plain string, JSON string, or structured blocks) into readable text.
 *
 * @param {unknown} content
 * @returns {string}
 */
export function parseFormatifText(content) {
    if (content === null || content === undefined) {
        return "";
    }

    if (typeof content === "string") {
        const trimmed = content.trim();
        if (!trimmed) {
            return "";
        }

        try {
            const decoded = JSON.parse(trimmed);
            if (typeof decoded === "string") {
                return decoded;
            }
            return parseFormatifText(decoded);
        } catch {
            return content;
        }
    }

    if (Array.isArray(content)) {
        return content
            .map((item) => {
                if (typeof item === "string") {
                    return item;
                }
                if (item && typeof item === "object") {
                    return (
                        item.text ||
                        item.content ||
                        item.props?.description ||
                        item.props?.text ||
                        item.props?.title ||
                        ""
                    );
                }
                return "";
            })
            .filter(Boolean)
            .join("\n\n");
    }

    if (typeof content === "object") {
        if (Array.isArray(content.content)) {
            return parseFormatifText(content.content);
        }
        if (typeof content.text === "string") {
            return content.text;
        }
        return JSON.stringify(content, null, 2);
    }

    return String(content);
}

/**
 * Convert stored rich text into plain text for summaries and search.
 *
 * @param {unknown} content
 * @returns {string}
 */
export function stripRichText(content) {
    const text = parseFormatifText(content);

    if (typeof DOMParser === 'undefined') {
        return text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    }

    const parsed = new DOMParser().parseFromString(text, 'text/html');
    return (parsed.body.textContent || '').replace(/\s+/g, ' ').trim();
}

/**
 * Split Formatif content into clean display paragraphs.
 *
 * @param {unknown} content
 * @returns {string[]}
 */
export function extractFormatifParagraphs(content) {
    const text = parseFormatifText(content).trim();
    if (!text) {
        return [];
    }

    return text
        .split(/\n{2,}|\r\n\r\n/)
        .map((paragraph) => paragraph.trim())
        .filter(Boolean);
}
