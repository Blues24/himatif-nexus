import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { mount } from "@vue/test-utils";
import { defineComponent } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { USER_PAGE_FADE_DURATION } from "@/utils/userPageMotion";

const { animateMock, removeMock, cancelMock } = vi.hoisted(() => {
    const cancelMock = vi.fn();
    const animateMock = vi.fn((targets, params) => ({
        targets,
        params,
        cancel: cancelMock,
    }));
    const removeMock = vi.fn();
    return { animateMock, removeMock, cancelMock };
});

vi.mock("animejs/animation", () => ({
    animate: animateMock,
}));

vi.mock("animejs/utils", () => ({
    remove: removeMock,
    stagger: vi.fn((value) => value),
}));

vi.mock("@inertiajs/vue3", () => ({
    Link: defineComponent({
        name: "Link",
        props: { href: { type: String, default: "#" } },
        template: '<a :href="href"><slot /></a>',
    }),
    usePage: () => ({
        props: {
            auth: { user: null },
            flash: {},
        },
    }),
}));

vi.mock("@/Components/AppFooter.vue", () => ({
    default: defineComponent({
        name: "AppFooter",
        template: '<footer data-testid="app-footer">Footer</footer>',
    }),
}));

function installMatchMedia(matches = false) {
    window.matchMedia = vi.fn(() => ({
        matches,
        media: "(prefers-reduced-motion: reduce)",
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    }));
}

describe("User Page Fade Transition (AuthenticatedLayout)", () => {
    let originalMatchMedia;

    const mockRoute = vi.fn((name) => {
        if (!name) {
            return { current: () => false };
        }
        return `/${name}`;
    });

    beforeEach(() => {
        originalMatchMedia = window.matchMedia;
        installMatchMedia(false);
        animateMock.mockClear();
        removeMock.mockClear();
        cancelMock.mockClear();
        mockRoute.mockClear();
        globalThis.route = mockRoute;
    });

    afterEach(() => {
        window.matchMedia = originalMatchMedia;
    });

    const mountLayout = (slots = { default: "<div>Page Content</div>" }) =>
        mount(AuthenticatedLayout, {
            slots,
            global: {
                mocks: {
                    $page: {
                        props: {
                            auth: { user: null },
                            flash: {},
                        },
                    },
                    route: mockRoute,
                },
            },
        });

    it("fades main content with crisp opacity transition while keeping nav and footer steady", () => {
        const wrapper = mountLayout();

        expect(animateMock).toHaveBeenCalledTimes(1);
        const [targets, params] = animateMock.mock.calls[0];

        expect(targets).toHaveLength(1);
        expect(targets[0]).toBe(wrapper.find("main[data-page-transition='fade']").element);
        expect(targets).not.toContain(wrapper.find("nav").element);
        expect(targets).not.toContain(wrapper.find("[data-testid='app-footer']").element);

        expect(params.opacity).toEqual([0, 1]);
        expect(params.duration).toBe(USER_PAGE_FADE_DURATION);
        expect(params.ease).toBe("out(3)");
        expect(targets[0].style.willChange).toBe("opacity");

        params.onComplete();
        expect(targets[0].style.opacity).toBe("");
        expect(targets[0].style.willChange).toBe("");
    });

    it("includes optional header slot element alongside main in the fade targets", () => {
        const wrapper = mountLayout({
            header: "<h1>Kegiatan</h1>",
            default: "<div>Body</div>",
        });

        expect(animateMock).toHaveBeenCalledTimes(1);
        const [targets] = animateMock.mock.calls[0];

        expect(targets).toHaveLength(2);
        expect(targets[0]).toBe(wrapper.find("header").element);
        expect(targets[1]).toBe(wrapper.find("main").element);
    });

    it("skips animation and keeps styles clean when prefers-reduced-motion is reduced", () => {
        installMatchMedia(true);

        const wrapper = mountLayout();
        const mainEl = wrapper.find("main").element;

        expect(animateMock).not.toHaveBeenCalled();
        expect(mainEl.style.opacity).toBe("");
        expect(mainEl.style.willChange).toBe("");
    });

    it("cancels active animation and clears styles on unmount", () => {
        const wrapper = mountLayout();
        const mainEl = wrapper.find("main").element;

        wrapper.unmount();

        expect(cancelMock).toHaveBeenCalledTimes(1);
        expect(removeMock).toHaveBeenCalledWith([mainEl]);
        expect(mainEl.style.opacity).toBe("");
        expect(mainEl.style.willChange).toBe("");
    });
});
