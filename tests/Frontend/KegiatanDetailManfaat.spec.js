import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import KegiatanDetail from "@/Pages/KegiatanDetail.vue";

const routeStub = (name, id) => (id ? `/${name}/${id}` : `/${name}`);
globalThis.route = routeStub;

vi.mock("@inertiajs/vue3", () => ({
    Link: {
        name: "Link",
        props: ["href"],
        template: "<a :href='href'><slot /></a>",
    },
    Head: {
        name: "Head",
        template: "<span />",
    },
    usePage: () => ({
        props: {
            auth: {
                user: null,
            },
            flash: {},
        },
    }),
}));

const mountOptions = {
    global: {
        mocks: {
            route: routeStub,
        },
        stubs: {
            AuthenticatedLayout: {
                template: "<div><slot /></div>",
            },
        },
    },
};

describe("KegiatanDetail.vue - Manfaat & Target Luaran Program", () => {
    it("renders custom manfaat_luaran when provided", () => {
        const wrapper = mount(KegiatanDetail, {
            ...mountOptions,
            props: {
                id: 1,
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Workshop Web Modern",
                    deskripsi_kegiatan: "<p>Belajar Vue dan Laravel.</p>",
                    tanggal_pelaksanaan: "2026-12-20",
                    status_kegiatan: "rencana",
                    manfaat_luaran: [
                        "Memahami arsitektur Inertia Vue",
                        "Portofolio aplikasi web siap produksi",
                    ],
                    tautan: [],
                },
                relatedKegiatans: [],
            },
        });

        expect(wrapper.text()).toContain("Manfaat & Target Luaran Program");
        expect(wrapper.text()).toContain("Memahami arsitektur Inertia Vue");
        expect(wrapper.text()).toContain("Portofolio aplikasi web siap produksi");
        expect(wrapper.text()).not.toContain(
            "Wadah pengembangan kompetensi dan kepemimpinan mahasiswa",
        );
    });

    it("falls back to default highlights when manfaat_luaran is empty or null", () => {
        const wrapper = mount(KegiatanDetail, {
            ...mountOptions,
            props: {
                id: 2,
                kegiatan: {
                    kegiatan_id: 2,
                    nama_kegiatan: "LKMM-M 2026",
                    deskripsi_kegiatan: "<p>Pelatihan manajemen.</p>",
                    tanggal_pelaksanaan: "2026-12-20",
                    status_kegiatan: "selesai",
                    manfaat_luaran: [],
                    tautan: [],
                },
                relatedKegiatans: [],
            },
        });

        expect(wrapper.text()).toContain(
            "Wadah pengembangan kompetensi dan kepemimpinan mahasiswa",
        );
        expect(wrapper.text()).toContain(
            "E-Sertifikat dan dokumentasi resmi kegiatan",
        );
    });
});
