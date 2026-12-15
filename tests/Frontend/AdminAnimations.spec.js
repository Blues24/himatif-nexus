import { defineComponent, ref } from "vue";
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import AdminFormTransition from "@/Components/Admin/AdminFormTransition.vue";
import Sidebar from "@/Components/Admin/Sidebar.vue";
import { useAdminFormDrawer } from "@/Components/Admin/useAdminFormDrawer";
import AdminDashboard from "@/Pages/Admin/Dashboard.vue";
import { confirmAdminAction } from "@/Components/Admin/confirmAdminAction";

const routerMock = { post: vi.fn(), get: vi.fn(), delete: vi.fn() };
const mockRoute = vi.fn((name) => `/${name || ""}`);
globalThis.route = mockRoute;

vi.mock("@inertiajs/vue3", () => ({
    Head: { name: "Head", template: "<span />" },
    Link: { name: "Link", props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        post: (...args) => routerMock.post(...args),
        get: (...args) => routerMock.get(...args),
        delete: (...args) => routerMock.delete(...args),
    },
    usePage: () => ({
        url: "/admin/dashboard",
        props: {
            auth: {
                user: {
                    nama: "Admin BPH",
                    role_slug: "bph",
                    role: { nama_role: "BPH" },
                },
            },
            flash: {},
        },
    }),
}));

const setReducedMotion = (reduced) => {
    window.matchMedia = vi.fn().mockImplementation((query) => ({
        matches: query === "(prefers-reduced-motion: reduce)" ? reduced : false,
        media: query,
        onchange: null,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        addListener: vi.fn(),
        removeListener: vi.fn(),
        dispatchEvent: vi.fn(),
    }));
};

const createDrawerHost = () => defineComponent({
    components: { AdminFormTransition },
    setup() {
        const showForm = ref(false);
        const { isGridClosed, onDrawerAfterLeave } = useAdminFormDrawer(showForm);
        return { showForm, isGridClosed, onDrawerAfterLeave };
    },
    template: `
        <div class="admin-grid" :class="{ 'form-closed': isGridClosed }">
            <section class="admin-panel">Table</section>
            <AdminFormTransition @after-leave="onDrawerAfterLeave">
                <aside v-if="showForm" class="admin-panel admin-form-panel">Form</aside>
            </AdminFormTransition>
        </div>
    `,
});

describe("AdminFormTransition & useAdminFormDrawer", () => {
    beforeEach(() => {
        setReducedMotion(false);
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it("keeps the 2-column grid open during leave animation until after-leave completes", async () => {
        const Host = createDrawerHost();
        const wrapper = mount(Host, { global: { stubs: { transition: false } } });

        expect(wrapper.find(".admin-grid").classes()).toContain("form-closed");
        expect(wrapper.find(".admin-form-panel").exists()).toBe(false);

        wrapper.vm.showForm = true;
        await wrapper.vm.$nextTick();

        expect(wrapper.find(".admin-grid").classes()).not.toContain("form-closed");
        expect(wrapper.find(".admin-form-panel").exists()).toBe(true);

        // Close drawer: grid must stay open while leave runs
        wrapper.vm.showForm = false;
        await wrapper.vm.$nextTick();
        expect(wrapper.find(".admin-grid").classes()).not.toContain("form-closed");

        // Wait for leave animation to finish cleanly
        await vi.waitFor(() => {
            expect(wrapper.find(".admin-form-panel").exists()).toBe(false);
            expect(wrapper.find(".admin-grid").classes()).toContain("form-closed");
        }, { timeout: 1000 });
    });

    it("completes immediately under prefers-reduced-motion", async () => {
        setReducedMotion(true);
        const Host = createDrawerHost();
        const wrapper = mount(Host, { global: { stubs: { transition: false } } });

        wrapper.vm.showForm = true;
        await wrapper.vm.$nextTick();
        expect(wrapper.find(".admin-form-panel").exists()).toBe(true);

        wrapper.vm.showForm = false;
        await wrapper.vm.$nextTick();
        await wrapper.vm.$nextTick();

        expect(wrapper.find(".admin-form-panel").exists()).toBe(false);
        expect(wrapper.find(".admin-grid").classes()).toContain("form-closed");
    });

    it("handles rapid close and reopen mid-leave without leaving inline styles stuck", async () => {
        const Host = createDrawerHost();
        const wrapper = mount(Host, { global: { stubs: { transition: false } } });

        wrapper.vm.showForm = true;
        await wrapper.vm.$nextTick();

        wrapper.vm.showForm = false;
        await wrapper.vm.$nextTick();
        expect(wrapper.find(".admin-grid").classes()).not.toContain("form-closed");

        // Re-open before leave finishes
        wrapper.vm.showForm = true;
        await wrapper.vm.$nextTick();

        await vi.waitFor(() => {
            const panelEl = wrapper.find(".admin-form-panel").element;
            expect(panelEl).toBeTruthy();
            expect(panelEl.style.opacity).toBe("");
            expect(panelEl.style.transform).toBe("");
        }, { timeout: 1000 });
    });
});

describe("Admin Dashboard Animations & Counter", () => {
    it("displays final KPI counts immediately when reduced motion is enabled", async () => {
        setReducedMotion(true);
        const wrapper = mount(AdminDashboard, {
            global: { stubs: { transition: false } },
            props: {
                role: "bph",
                stats: {
                    pending_orders: 7,
                    pending_rentals: 4,
                    upcoming_events: 2,
                    published_articles: 9,
                    draft_articles: 1,
                },
            },
        });

        await wrapper.vm.$nextTick();

        const cards = wrapper.findAll(".admin-stat-card");
        expect(cards).toHaveLength(4);
        // Synchronous final values without waiting for counter timers
        expect(cards[0].find("strong").text()).toBe("7");
        expect(cards[1].find("strong").text()).toBe("4");
        expect(wrapper.findAll(".sidebar-link").length).toBeGreaterThan(0);
    });

    it("clears inline entrance styles when Sidebar mobile drawer toggles mid-animation", async () => {
        setReducedMotion(false);
        const wrapper = mount(Sidebar, {
            props: { mobileOpen: false },
        });

        await wrapper.setProps({ mobileOpen: true });
        await wrapper.setProps({ mobileOpen: false });

        const navLinks = wrapper.findAll(".sidebar-link");
        expect(navLinks.length).toBeGreaterThan(0);
        navLinks.forEach((linkWrapper) => {
            expect(linkWrapper.element.style.opacity).toBe("");
            expect(linkWrapper.element.style.transform).toBe("");
        });
    });

    it("counts KPI numbers up on mount and counts down/up when stats change", async () => {
        setReducedMotion(false);
        const wrapper = mount(AdminDashboard, {
            global: { stubs: { transition: false } },
            props: {
                role: "bph",
                stats: {
                    pending_orders: 12,
                    pending_rentals: 6,
                    upcoming_events: 3,
                    published_articles: 5,
                    draft_articles: 2,
                },
            },
        });

        await vi.waitFor(() => {
            expect(wrapper.findAll(".admin-stat-card")[0].find("strong").text()).toBe("12");
            expect(wrapper.findAll(".admin-stat-card")[1].find("strong").text()).toBe("6");
        }, { timeout: 1500 });

        // Simulate count down (e.g. approving/resolving rentals & orders) and count up
        await wrapper.setProps({
            stats: {
                pending_orders: 4,
                pending_rentals: 15,
                upcoming_events: 3,
                published_articles: 5,
                draft_articles: 2,
            },
        });

        await vi.waitFor(() => {
            expect(wrapper.findAll(".admin-stat-card")[0].find("strong").text()).toBe("4");
            expect(wrapper.findAll(".admin-stat-card")[1].find("strong").text()).toBe("15");
        }, { timeout: 1500 });
    });

    it("animates and resolves AdminLayout confirmation modal cleanly", async () => {
        setReducedMotion(true);
        const wrapper = mount(AdminDashboard, {
            global: { stubs: { transition: false } },
            props: {
                role: "bph",
                stats: {},
                pendingRentals: [
                    {
                        id: 1,
                        nama_penyewa: "Raka",
                        nama_alat: "Proyektor",
                        tanggal_mulai: "2026-12-15",
                        tanggal_selesai: "2026-12-16",
                    },
                ],
            },
        });

        const promise = confirmAdminAction({
            title: "Konfirmasi uji",
            message: "Pesan uji modal.",
            confirmLabel: "Lanjut",
        });

        await wrapper.vm.$nextTick();
        expect(wrapper.find(".admin-confirm-dialog").exists()).toBe(true);

        await wrapper.find(".admin-confirm-dialog__cancel").trigger("click");
        const result = await promise;
        expect(result).toBe(false);
        await wrapper.vm.$nextTick();
        expect(wrapper.find(".admin-confirm-dialog").exists()).toBe(false);
    });

    it("settles previous confirmation dialog cleanly if triggered twice rapidly", async () => {
        setReducedMotion(false);
        const wrapper = mount(AdminDashboard, {
            global: { stubs: { transition: false } },
            props: { role: "bph", stats: {} },
        });

        const firstPromise = confirmAdminAction({
            title: "Konfirmasi pertama",
            message: "Pertama",
            confirmLabel: "Ya",
        });
        await wrapper.vm.$nextTick();

        const secondPromise = confirmAdminAction({
            title: "Konfirmasi kedua",
            message: "Kedua",
            confirmLabel: "Lanjut",
        });
        await wrapper.vm.$nextTick();

        expect(await firstPromise).toBe(false);
        expect(wrapper.find("#admin-confirm-title").text()).toBe("Konfirmasi kedua");

        await wrapper.find(".admin-confirm-dialog .admin-button.danger, .admin-confirm-dialog .admin-button.primary").trigger("click");
        expect(await secondPromise).toBe(true);
    });
});
