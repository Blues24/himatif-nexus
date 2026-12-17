import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent } from "vue";
import KegiatanDetail from "@/Pages/KegiatanDetail.vue";

vi.mock("@inertiajs/vue3", () => ({
    Head: defineComponent({ name: "Head", props: ["title"], template: "<span />" }),
    Link: defineComponent({
        name: "Link",
        props: { href: { type: String, default: "#" } },
        template: '<a :href="href"><slot /></a>',
    }),
    usePage: () => ({
        props: {
            auth: { user: null },
        },
    }),
}));

vi.mock("@/Layouts/AuthenticatedLayout.vue", () => ({
    default: defineComponent({
        name: "AuthenticatedLayout",
        template: "<div><slot /></div>",
    }),
}));

describe("KegiatanDetail.vue component rendering", () => {
    const mockRoute = vi.fn((name, arg) => `/${name}${arg ? `/${arg}` : ""}`);

    it("renders kegiatan detail content, image, registration and drive links without runtime errors", () => {
        const wrapper = mount(KegiatanDetail, {
            props: {
                id: 2,
                kegiatan: {
                    kegiatan_id: 2,
                    nama_kegiatan: "LKMM-M 2026",
                    deskripsi_kegiatan: "<p>Pelatihan manajemen mahasiswa.</p>",
                    tanggal_pelaksanaan: "2026-12-19",
                    waktu_pelaksanaan: "07:00 - 17:00",
                    lokasi_kegiatan: "GSC Lantai 2 POLINDRA",
                    target_sasaran: "Mahasiswa Teknik Informatika",
                    status_kegiatan: "rencana",
                    gambar_kegiatan: "kegiatan/lkmm-m-2026.jpg",
                    tautan_pendaftaran: "https://forms.gle/daftar",
                    tautan: [
                        { jenis: "gform", label: "Daftar Peserta", url: "https://forms.gle/peserta" },
                        { jenis: "gdrive", label: "Folder Dokumentasi", url: "https://drive.google.com/drive/folders/abc" },
                    ],
                },
                relatedKegiatans: [
                    {
                        kegiatan_id: 1,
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
            },
        });

        expect(wrapper.find("h1").text()).toBe("LKMM-M 2026");
        expect(wrapper.text()).toContain("Akan Datang");
        expect(wrapper.text()).toContain("Pelatihan manajemen mahasiswa.");
        expect(wrapper.find("img").attributes("src")).toBe("/storage/kegiatan/lkmm-m-2026.jpg");
        expect(wrapper.text()).toContain("Daftar Peserta");
        expect(wrapper.text()).toContain("Folder Dokumentasi");
        expect(wrapper.text()).toContain("PKPS 2026");
    });

    it("renders safely with fallback labels when kegiatan prop is null", () => {
        const wrapper = mount(KegiatanDetail, {
            props: {
                id: 99,
                kegiatan: null,
                relatedKegiatans: [],
            },
            global: {
                mocks: {
                    route: mockRoute,
                },
            },
        });

        expect(wrapper.find("h1").text()).toBe("Detail Kegiatan HIMATIF");
        expect(wrapper.text()).toContain("Agenda");
    });
});
