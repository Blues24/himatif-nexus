import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import KegiatanDetail from "@/Pages/KegiatanDetail.vue";

const mockRoute = vi.fn((name, param) => `/${name}${param ? `/${param}` : ""}`);
globalThis.route = mockRoute;

vi.mock("@inertiajs/vue3", () => ({
    Link: {
        name: "Link",
        props: ["href"],
        template: "<a :href='href'><slot /></a>",
    },
    Head: {
        name: "Head",
        props: ["title"],
        template: "<span />",
    },
    usePage: () => ({
        props: {
            auth: {
                user: { role_slug: "infokom", name: "Admin Infokom" },
            },
        },
    }),
}));

describe("KegiatanDetail.vue", () => {
    it("mounts and renders event details, documentation links, and registration links without runtime errors", () => {
        const wrapper = mount(KegiatanDetail, {
            props: {
                id: 8,
                kegiatan: {
                    kegiatan_id: 8,
                    nama_kegiatan: "LKMMD 2026",
                    deskripsi_kegiatan: "<p style=\"text-align: justify;\">Detail kegiatan resmi.</p>",
                    tanggal_pelaksanaan: "2026-10-24",
                    waktu_pelaksanaan: "07:00 - 17:00",
                    lokasi_kegiatan: "Kampus Polindra",
                    target_sasaran: "Mahasiswa TI Tingkat 1",
                    status_kegiatan: "selesai",
                    gambar_kegiatan: "kegiatan/lkmmd-2026.jpg",
                    tautan: [
                        { jenis: "gform", label: "Daftar Peserta", url: "https://forms.gle/abc" },
                        { jenis: "gdrive", label: "Foto Hari 2", url: "https://drive.google.com/drive/folders/xyz" },
                    ],
                },
                relatedKegiatans: [
                    {
                        kegiatan_id: 4,
                        nama_kegiatan: "PKPS 2026",
                        tanggal_pelaksanaan: "2026-08-12",
                        status_kegiatan: "selesai",
                    },
                ],
            },
            global: {
                mocks: {
                    route: mockRoute,
                },
                stubs: {
                    AuthenticatedLayout: {
                        template: "<div><slot /></div>",
                    },
                },
            },
        });

        expect(wrapper.text()).toContain("LKMMD 2026");
        expect(wrapper.text()).toContain("24 Oktober 2026");
        expect(wrapper.text()).toContain("07:00 - 17:00");
        expect(wrapper.text()).toContain("Kampus Polindra");
        expect(wrapper.text()).toContain("Mahasiswa TI Tingkat 1");
        expect(wrapper.text()).toContain("Daftar Peserta");
        expect(wrapper.text()).toContain("Foto Hari 2");
        expect(wrapper.text()).toContain("PKPS 2026");
        expect(wrapper.text()).toContain("Edit di Admin");
    });
});
