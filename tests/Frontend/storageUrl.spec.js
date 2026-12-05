import { describe, expect, it } from "vitest";
import { resolveStorageUrl } from "@/utils/storageUrl";

describe("resolveStorageUrl", () => {
    it("returns null for empty or invalid values", () => {
        expect(resolveStorageUrl(null)).toBeNull();
        expect(resolveStorageUrl(undefined)).toBeNull();
        expect(resolveStorageUrl("")).toBeNull();
        expect(resolveStorageUrl("   ")).toBeNull();
    });

    it("prepends /storage/ for relative storage paths", () => {
        expect(resolveStorageUrl("produk/kaos.jpg")).toBe("/storage/produk/kaos.jpg");
    });

    it("preserves already-rooted or external URLs", () => {
        expect(resolveStorageUrl("/storage/produk/kaos.jpg")).toBe("/storage/produk/kaos.jpg");
        expect(resolveStorageUrl("/images/logo-himatif.png")).toBe("/images/logo-himatif.png");
        expect(resolveStorageUrl("https://example.com/kaos.jpg")).toBe("https://example.com/kaos.jpg");
    });
});
