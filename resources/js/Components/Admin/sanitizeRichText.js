const ALLOWED_TAGS = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'BLOCKQUOTE', 'A']);

export function sanitizeRichText(value) {
    const document = new DOMParser().parseFromString(String(value || ''), 'text/html');

    const cleanNode = (node) => {
        for (const child of [...node.childNodes]) {
            if (child.nodeType === Node.COMMENT_NODE) {
                child.remove();
                continue;
            }

            if (child.nodeType !== Node.ELEMENT_NODE) {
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

            for (const attribute of [...child.attributes]) {
                if (child.tagName !== 'A' || attribute.name !== 'href') {
                    child.removeAttribute(attribute.name);
                }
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
