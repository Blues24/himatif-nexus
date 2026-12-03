import { describe, expect, it } from "vitest";
import {
    extractFormatifParagraphs,
    parseFormatifText,
} from "@/utils/formatifContent";

describe("formatifContent", () => {
    it("parses JSON-encoded strings and plain strings", () => {
        expect(parseFormatifText('"Halo\\n\\nDunia"')).toBe("Halo\n\nDunia");
        expect(parseFormatifText("Teks biasa")).toBe("Teks biasa");
        expect(parseFormatifText(null)).toBe("");
    });

    it("extracts readable text from structured block arrays", () => {
        const blocks = [
            { component: "BannerBlock", props: { title: "Judul Blok", description: "Isi blok" } },
            { text: "Paragraf kedua" },
        ];

        expect(extractFormatifParagraphs(blocks)).toEqual([
            "Isi blok",
            "Paragraf kedua",
        ]);
    });

    it("splits paragraphs cleanly on blank lines", () => {
        expect(extractFormatifParagraphs('"Paragraf satu\\n\\nParagraf dua"')).toEqual([
            "Paragraf satu",
            "Paragraf dua",
        ]);
    });
});
