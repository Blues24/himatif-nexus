const ALLOWED_TAGS = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'BLOCKQUOTE', 'A']);
const ALIGNABLE_TAGS = new Set(['P', 'H2', 'H3', 'BLOCKQUOTE', 'UL', 'OL', 'LI']);
const ALLOWED_ALIGNMENTS = new Set(['left', 'center', 'right', 'justify']);

const normalizeAlignment = (rawValue) => {
    const value = String(rawValue || '').trim().toLowerCase();
    if (value === 'start') {
        return 'left';
    }
    if (value === 'end') {
        return 'right';
    }
    return ALLOWED_ALIGNMENTS.has(value) ? value : null;
};

const extractTextAlign = (element) => {
    const style = element.getAttribute('style') || '';
    const styleMatch = style.match(/(?:^|;)\s*text-align\s*:\s*([a-z-]+)/i);
    if (styleMatch) {
        const normalized = normalizeAlignment(styleMatch[1]);
        if (normalized) {
            return normalized;
        }
    }

    return normalizeAlignment(element.getAttribute('align'));
};

export function sanitizeRichText(value) {
    const document = new DOMParser().parseFromString(String(value || ''), 'text/html');

    const cleanNode = (node) => {
        for (const child of Array.from(node.childNodes)) {
            if (child.nodeType === Node.COMMENT_NODE) {
                child.remove();
                continue;
            }

            if (child.nodeType !== Node.ELEMENT_NODE) {
                continue;
            }

            if (child.tagName === 'SCRIPT' || child.tagName === 'STYLE') {
                child.remove();
                continue;
            }

            if (child.tagName === 'DIV') {
                const divAlignment = extractTextAlign(child);
                cleanNode(child);
                const nodes = [...child.childNodes];
                const hasBlockContent = nodes.some((item) =>
                    item.nodeType === Node.ELEMENT_NODE
                    && ['P', 'UL', 'OL', 'H2', 'H3', 'BLOCKQUOTE'].includes(item.tagName)
                );

                if (hasBlockContent) {
                    if (divAlignment) {
                        for (const item of nodes) {
                            if (item.nodeType === Node.ELEMENT_NODE && ALIGNABLE_TAGS.has(item.tagName) && !item.style.textAlign) {
                                item.style.textAlign = divAlignment;
                            }
                        }
                    }
                    child.replaceWith(...nodes);
                } else {
                    const paragraph = document.createElement('p');
                    if (divAlignment) {
                        paragraph.style.textAlign = divAlignment;
                    }
                    paragraph.append(...nodes);
                    child.replaceWith(paragraph);
                }

                continue;
            }

            if (child.tagName === 'SPAN') {
                const style = child.getAttribute('style') || '';
                const isBold = /font-weight\s*:\s*(bold|[6-9]00)/i.test(style);
                const isItalic = /font-style\s*:\s*italic/i.test(style);
                cleanNode(child);

                let nodes = [...child.childNodes];
                if (isBold) {
                    const strong = document.createElement('strong');
                    strong.append(...nodes);
                    nodes = [strong];
                }
                if (isItalic) {
                    const emphasis = document.createElement('em');
                    emphasis.append(...nodes);
                    nodes = [emphasis];
                }

                child.replaceWith(...nodes);
                continue;
            }

            if (!ALLOWED_TAGS.has(child.tagName)) {
                cleanNode(child);
                child.replaceWith(...child.childNodes);
                continue;
            }

            const alignment = ALIGNABLE_TAGS.has(child.tagName) ? extractTextAlign(child) : null;

            for (const attribute of Array.from(child.attributes)) {
                if (child.tagName !== 'A' || attribute.name !== 'href') {
                    child.removeAttribute(attribute.name);
                }
            }

            if (alignment) {
                child.style.textAlign = alignment;
            }

            if (child.tagName === 'A') {
                const href = child.getAttribute('href') || '';
                if (!/^(https?:|mailto:)/i.test(href)) {
                    child.removeAttribute('href');
                }
            }

            cleanNode(child);
        }
    };

    cleanNode(document.body);

    return document.body.innerHTML;
}
