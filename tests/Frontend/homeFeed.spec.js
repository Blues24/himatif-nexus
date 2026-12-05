import { describe, expect, it } from "vitest";
import { buildHomeActivities } from "@/utils/homeFeed";

describe("homeFeed", () => {
    const kegiatans = [
        {
            kegiatan_id: 10,
            nama_kegiatan: "Hackathon HIMATIF",
            deskripsi_kegiatan: "Kompetisi inovasi aplikasi kampus.",
            tanggal_pelaksanaan: "2026-12-20",
            status_kegiatan: "rencana",
            gambar_kegiatan: "kegiatan/hack.png",
        },
        {
            kegiatan_id: 11,
            nama_kegiatan: "Workshop Cloud",
            deskripsi_kegiatan: "Pelatihan deploy aplikasi modern.",
            tanggal_pelaksanaan: "2026-12-25",
            status_kegiatan: "berjalan",
            gambar_kegiatan: null,
        },
        {
            kegiatan_id: 12,
            nama_kegiatan: "LKMM-D",
            deskripsi_kegiatan: "Kaderisasi mahasiswa informatika.",
            tanggal_pelaksanaan: "2026-10-18",
            status_kegiatan: "selesai",
            gambar_kegiatan: null,
        },
    ];

    const articles = [
        {
            formatif_id: 21,
            judul: "Tips Menang Lomba Gemastik",
            kategori: "Lomba",
            text_konten: JSON.stringify("Persiapkan proposal sejak awal."),
            thumbnail_path: "formatif/gemastik.jpg",
            created_at: "2026-12-01T10:00:00Z",
            user: { nama: "Humas Infokom" },
        },
        {
            formatif_id: 22,
            judul: "Modul Study Club Laravel",
            kategori: "Edukasi",
            text_konten: "Panduan lengkap Eloquent dan Inertia.",
            thumbnail_path: null,
            created_at: "2026-12-02T10:00:00Z",
        },
    ];

    it("interleaves kegiatan and informasi up to the card limit in semua mode", () => {
        const result = buildHomeActivities(kegiatans, articles, "semua", 4);

        expect(result.map((item) => item.key)).toEqual([
            "kegiatan-10",
            "informasi-21",
            "kegiatan-11",
            "informasi-22",
        ]);
        expect(result[0].image).toBe("/storage/kegiatan/hack.png");
        expect(result[1].desc).toBe("Persiapkan proposal sejak awal.");
        expect(result[1].meta).toBe("Humas Infokom");
    });

    it("filters only kegiatan or only informasi when requested", () => {
        const onlyKegiatan = buildHomeActivities(kegiatans, articles, "kegiatan", 4);
        const onlyInformasi = buildHomeActivities(kegiatans, articles, "informasi", 4);

        expect(onlyKegiatan.map((item) => item.key)).toEqual([
            "kegiatan-10",
            "kegiatan-11",
            "kegiatan-12",
        ]);
        expect(onlyInformasi.map((item) => item.key)).toEqual([
            "informasi-21",
            "informasi-22",
        ]);
    });

    it("fills available slots when one source is empty", () => {
        const result = buildHomeActivities(kegiatans, [], "semua", 4);
        expect(result.map((item) => item.key)).toEqual([
            "kegiatan-10",
            "kegiatan-11",
            "kegiatan-12",
        ]);
        expect(buildHomeActivities([], [], "semua", 4)).toEqual([]);
    });
});
