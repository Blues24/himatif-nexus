import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Dashboard from "@/Pages/Dashboard.vue";

// Mock route function - must be available as global `route`
const mockRoute = vi.fn(function mockRoute(name, ...args) {
    if (!name) {
        return {
            current: (pattern) => pattern === "beranda*" || pattern === "beranda.alt",
        };
    }

    const routes = {
        "beranda": "/",
        "beranda.alt": "/beranda",
        "dashboard": "/dashboard",
        "informasi": "/informasi",
        "informasi.show": "/informasi/1",
        "kegiatan.index": "/kegiatan",
        "kegiatan.show": "/kegiatan/1",
        "admin.dashboard.index": "/admin/dashboard",
        "penyewaan-inventaris": "/penyewaan-inventaris",
        "produk.index": "/produk",
        "login": "/login",
        "profile.edit": "/profile/edit",
    };

    if (args.length > 0) {
        const base = routes[name] || "#";
        return base.replace(/:\w+/g, args[0]);
    }

    return routes[name] || "#";
});

// Assign route to globalThis BEFORE Dashboard import
globalThis.route = mockRoute;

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

describe("Dashboard.vue - Guest Public Beranda Navigation", () => {
    const baseMountOptions = {
        global: {
            mocks: {
                $page: {
                    props: {
                        auth: { user: null },
                        flash: {},
                        danus: { whatsapp: "081234567890" },
                        manset: { whatsapp: "081234567890" },
                    },
                },
                route: mockRoute,
            },
        },
    };

    it("renders public beranda content for unauthenticated guest on beranda.alt", async () => {
        const latestKegiatans = [
            {
                kegiatan_id: 1,
                nama_kegiatan: "Seminar AI",
                deskripsi_kegiatan: "AI workshop",
                tanggal_pelaksanaan: "2026-12-20",
                status_kegiatan: "berjalan",
                gambar_kegiatan: null,
                badgeText: "Kegiatan",
                badgeClass: "bg-blue-100 text-blue-800",
                footerLabel: "Lihat Detail",
                type: "kegiatan",
                typeLabel: "Kegiatan",
                image: null,
                date: "20 Des 2026",
                meta: "Humas",
                desc: "AI workshop",
                title: "Seminar AI",
            },
        ];
        const latestArticles = [
            {
                formatif_id: 1,
                judul: "Info Hackathon",
                kategori: "Lomba",
                text_konten: "Hackathon terbaru",
                thumbnail_path: null,
                created_at: "2026-12-10T10:00:00Z",
                user: { nama: "Admin" },
                badgeText: "Informasi",
                badgeClass: "bg-green-100 text-green-800",
                footerLabel: "Baca Selengkapnya",
                type: "informasi",
                typeLabel: "Informasi",
                image: null,
                date: "10 Des 2026",
                meta: "Admin",
                desc: "Info hackathon",
                title: "Info Hackathon",
            },
        ];

        const wrapper = mount(Dashboard, {
            ...baseMountOptions,
            props: {
                latestKegiatans,
                latestArticles,
            },
        });

        // Verify no admin/status bar for guests
        expect(wrapper.text()).not.toContain("Kelola Akun");
        expect(wrapper.text()).not.toContain("(Sesi Admin Aktif)");

        // Verify hero heading exists
        expect(wrapper.find("h1").text()).toContain("Himpunan Mahasiswa");

        // Verify "Teknik Informatika" is visible
        expect(wrapper.text()).toContain("Teknik Informatika");

        // Beranda nav link has active styling (text-orange-600)
        const berandaLinks = wrapper.findAll("nav a");
        const berandaLink = berandaLinks.find((a) => a.text().includes("Beranda"));
        expect(berandaLink).toBeDefined();
        expect(berandaLink.classes()).toContain("text-orange-600");
    });

    it("shows Login Admin link for unauthenticated guest", async () => {
        const wrapper = mount(Dashboard, {
            ...baseMountOptions,
            props: {
                latestKegiatans: [],
                latestArticles: [],
            },
        });

        // Check that Login Admin link would be present in layout for guest
        const loginLink = wrapper.find('a[href="/login"]');
        expect(loginLink.exists()).toBe(true);
        expect(loginLink.text()).toContain("Login Admin");
    });

    it("filtering agenda items toggles between Kegiatan, Informasi, and Semua views", async () => {
        const kegiatans = [
            {
                kegiatan_id: 1,
                nama_kegiatan: "Seminar AI",
                deskripsi_kegiatan: "AI workshop",
                tanggal_pelaksanaan: "2026-12-20",
                status_kegiatan: "berjalan",
                gambar_kegiatan: null,
                badgeText: "Kegiatan",
                badgeClass: "bg-blue-100 text-blue-800",
                footerLabel: "Lihat Detail",
                type: "kegiatan",
                typeLabel: "Kegiatan",
                image: null,
                date: "20 Des 2026",
                meta: "Humas",
                desc: "AI workshop",
                title: "Seminar AI",
            },
        ];
        const articles = [
            {
                formatif_id: 1,
                judul: "Info Hackathon",
                kategori: "Lomba",
                text_konten: "Hackathon terbaru",
                thumbnail_path: null,
                created_at: "2026-12-10T10:00:00Z",
                user: { nama: "Admin" },
                badgeText: "Informasi",
                badgeClass: "bg-green-100 text-green-800",
                footerLabel: "Baca",
                type: "informasi",
                typeLabel: "Informasi",
                image: null,
                date: "10 Des 2026",
                meta: "Admin",
                desc: "Info hackathon",
                title: "Info Hackathon",
            },
        ];

        const wrapper = mount(Dashboard, {
            ...baseMountOptions,
            props: {
                latestKegiatans: kegiatans,
                latestArticles: articles,
            },
        });

        // Initially filter is "semua" and shows both
        expect(wrapper.vm.activityFilter).toBe("semua");
        const agendaCards = wrapper.findAll("a").filter((a) => a.text().includes("Seminar AI") || a.text().includes("Info Hackathon"));
        expect(agendaCards.length).toBe(2);

        // Click "Kegiatan" filter - should hide Info Hackathon
        const kegiatanPill = wrapper.findAll("button").find((b) => b.text().includes("Kegiatan"));
        await kegiatanPill.trigger("click");
        expect(wrapper.vm.activityFilter).toBe("kegiatan");
        expect(wrapper.text()).toContain("Seminar AI");
        expect(wrapper.text()).not.toContain("Info Hackathon");

        // Click "Informasi" filter - should hide Seminar AI
        const informasiPill = wrapper.findAll("button").find((b) => b.text().includes("Informasi"));
        await informasiPill.trigger("click");
        expect(wrapper.vm.activityFilter).toBe("informasi");
        expect(wrapper.text()).toContain("Info Hackathon");
        expect(wrapper.text()).not.toContain("Seminar AI");

        // Click "Semua" filter - should restore both
        const semuaPill = wrapper.findAll("button").find((b) => b.text().includes("Semua"));
        await semuaPill.trigger("click");
        expect(wrapper.vm.activityFilter).toBe("semua");
        expect(wrapper.text()).toContain("Seminar AI");
        expect(wrapper.text()).toContain("Info Hackathon");
    });

    it("clicking Kegiatan filter when empty shows Lihat Semua", async () => {
        const wrapper = mount(Dashboard, {
            ...baseMountOptions,
            props: {
                latestKegiatans: [],
                latestArticles: [],
            },
        });

        // Initially filter is "semua"
        expect(wrapper.vm.activityFilter).toBe("semua");

        // Click "Kegiatan" filter pill when empty
        const kegiatanPill = wrapper.findAll("button").find((b) => b.text().includes("Kegiatan"));
        expect(kegiatanPill).toBeDefined();

        await kegiatanPill.trigger("click");
        expect(wrapper.vm.activityFilter).toBe("kegiatan");

        // Should show "Lihat Semua" message when no items match filter
        expect(wrapper.text()).toContain("Lihat Semua");
    });

    it("clicking Slide 2 activates it with w-8 class", async () => {
        const wrapper = mount(Dashboard, {
            ...baseMountOptions,
            props: {
                latestKegiatans: [],
                latestArticles: [],
            },
        });

        // Click Slide 2 button
        const slide2Btn = wrapper.find('button[title="Slide 2"]');
        await slide2Btn.trigger("click");

        // Slide 2 should have w-8 class
        expect(slide2Btn.classes()).toContain("w-8");

        // Slide 1 should have w-2 class
        const slide1Btn = wrapper.find('button[title="Slide 1"]');
        expect(slide1Btn.classes()).toContain("w-2");
    });
});