import { describe, expect, it } from "vitest";
import { sanitizeRichText } from "@/Components/Admin/sanitizeRichText";

describe("sanitizeRichText", () => {
    it("preserves left, center, right, and justify text alignment on paragraphs and blocks", () => {
        const html = [
            '<p style="text-align: left;">Kiri</p>',
            '<p style="text-align: center;">Tengah</p>',
            '<p style="text-align: right;">Kanan</p>',
            '<p style="text-align: justify;">Rata kanan kiri</p>',
            '<h2 style="text-align: center;">Judul Tengah</h2>',
            '<blockquote style="text-align: right;">Kutipan</blockquote>',
        ].join("");

        const sanitized = sanitizeRichText(html);

        expect(sanitized).toContain('style="text-align: left;"');
        expect(sanitized).toContain('style="text-align: center;"');
        expect(sanitized).toContain('style="text-align: right;"');
        expect(sanitized).toContain('style="text-align: justify;"');
    });

    it("converts aligned div containers and legacy align attributes cleanly", () => {
        expect(sanitizeRichText('<div style="text-align: justify;">Isi</div>')).toBe(
            '<p style="text-align: justify;">Isi</p>',
        );
        expect(sanitizeRichText('<p align="center">Tengah</p>')).toBe(
            '<p style="text-align: center;">Tengah</p>',
        );
        expect(sanitizeRichText('<p style="text-align: end;">Ujung</p>')).toBe(
            '<p style="text-align: right;">Ujung</p>',
        );
    });

    it("strips unsafe inline styles, scripts, and disallowed alignment values", () => {
        const dirty =
            '<p style="color: red; position: fixed; text-align: justify;" onclick="alert(1)">Aman</p>' +
            '<p style="text-align: invalid-value;">Lain</p><script>alert(1)</script>';

        const sanitized = sanitizeRichText(dirty);

        expect(sanitized).toBe('<p style="text-align: justify;">Aman</p><p>Lain</p>');
    });
});
