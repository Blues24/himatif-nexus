import { describe, expect, it, vi, beforeEach, afterEach } from "vitest";
import { mount } from "@vue/test-utils";
import { defineComponent } from "vue";
import Dashboard from "@/Pages/Dashboard.vue";
import { HomeMotion, prefersReducedMotion } from "@/utils/homeMotion";

const { animateMock, timelineAddMock, createTimelineMock, staggerMock, removeMock, timelineState } = vi.hoisted(() => {
    const timelineState = { lastConfig: null };
    const animateMock = vi.fn((target, params) => ({
        target,
        params,
        cancel: vi.fn(),
        pause: vi.fn(),
        play: vi.fn(),
    }));
    const timelineAddMock = vi.fn();
    const createTimelineMock = vi.fn((params = {}) => {
        timelineState.lastConfig = params;
        return {
            add: timelineAddMock,
            cancel: vi.fn(),
            pause: vi.fn(),
            play: vi.fn(),
            __params: params,
        };
    });
    const staggerMock = vi.fn((value) => value);
    const removeMock = vi.fn();
    return { animateMock, timelineAddMock, createTimelineMock, staggerMock, removeMock, timelineState };
});

vi.mock("animejs/animation", () => ({
    animate: animateMock,
}));

vi.mock("animejs/timeline", () => ({
    createTimeline: createTimelineMock,
}));

vi.mock("animejs/utils", () => ({
    stagger: staggerMock,
    remove: removeMock,
}));

vi.mock("@inertiajs/vue3", () => ({
    Head: defineComponent({ name: "Head", template: "<div><slot /></div>" }),
    Link: defineComponent({
        name: "Link",
        props: { href: { type: String, default: "#" } },
        template: '<a :href="href"><slot /></a>',
    }),
    usePage: () => ({
        props: {
            auth: {
                user: null,
            },
        },
    }),
}));

vi.mock("@/Layouts/AuthenticatedLayout.vue", () => ({
    default: defineComponent({
        name: "AuthenticatedLayout",
        template: "<div><slot /></div>",
    }),
}));

function installMatchMedia(matches = false) {
    const matchMedia = vi.fn(() => ({
        matches,
        media: "(prefers-reduced-motion: reduce)",
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    }));
    window.matchMedia = matchMedia;
    return matchMedia;
}

class MockIntersectionObserver {
    constructor(callback, options) {
        this.callback = callback;
        this.options = options;
        this.observe = vi.fn();
        this.unobserve = vi.fn();
        this.disconnect = vi.fn();
        MockIntersectionObserver.instances.push(this);
    }

    trigger(entries) {
        this.callback(entries, this);
    }
}
MockIntersectionObserver.instances = [];

function installIntersectionObserver() {
    MockIntersectionObserver.instances = [];
    globalThis.IntersectionObserver = MockIntersectionObserver;
    window.IntersectionObserver = MockIntersectionObserver;
}

function mountDashboard() {
    return mount(Dashboard, {
        props: {
            latestKegiatans: [
                {
                    id: 1,
                    nama: "Workshop Laravel",
                    deskripsi: "Belajar Laravel",
                    tanggal_pelaksanaan: "2026-12-20",
                    status: "open",
                    image_url: null,
                },
            ],
            latestArticles: [
                {
                    id: 2,
                    judul: "Info Himpunan",
                    isi: "Konten informasi",
                    created_at: "2026-12-10T00:00:00Z",
                    image_url: null,
                },
            ],
        },
        global: {
            mocks: {
                route: (name) => `/${name}`,
            },
        },
    });
}

describe("prefersReducedMotion", () => {
    const originalWindow = globalThis.window;

    afterEach(() => {
        globalThis.window = originalWindow;
    });

    it("returns false when window is undefined (SSR)", () => {
        // @ts-ignore
        delete globalThis.window;
        expect(prefersReducedMotion()).toBe(false);
        globalThis.window = originalWindow;
    });

    it("returns false when matchMedia is not a function", () => {
        globalThis.window = { ...originalWindow, matchMedia: undefined };
        expect(prefersReducedMotion()).toBe(false);
    });

    it("returns true when prefers-reduced-motion: reduce is matched", () => {
        globalThis.window = { ...originalWindow, matchMedia: vi.fn(() => ({ matches: true })) };
        expect(prefersReducedMotion()).toBe(true);
    });

    it("returns false when prefers-reduced-motion: reduce is not matched", () => {
        globalThis.window = { ...originalWindow, matchMedia: vi.fn(() => ({ matches: false })) };
        expect(prefersReducedMotion()).toBe(false);
    });
});

describe("HomeMotion (animejs v5)", () => {
    let motion;

    beforeEach(() => {
        vi.clearAllMocks();
        MockIntersectionObserver.instances = [];
        timelineState.lastConfig = null;
        document.body.innerHTML = "";
        installMatchMedia(false);
        installIntersectionObserver();
        motion = new HomeMotion();
    });

    afterEach(() => {
        if (motion) motion.destroy();
    });

    it("initializes with clean state", () => {
        expect(motion.timeline).toBeNull();
        expect(motion.scrollObservers.size).toBe(0);
        expect(motion.activeInstances.size).toBe(0);
        expect(motion.heroAnimated).toBe(false);
        expect(motion.revealedTargets).toBeInstanceOf(WeakSet);
    });

    it("skips setup when reduced motion is preferred", () => {
        installMatchMedia(true);
        motion.init();
        expect(MockIntersectionObserver.instances.length).toBe(0);
        expect(createTimelineMock).not.toHaveBeenCalled();
    });

    it("skips setup when IntersectionObserver is unavailable", () => {
        delete globalThis.IntersectionObserver;
        delete window.IntersectionObserver;
        motion.init();
        expect(MockIntersectionObserver.instances.length).toBe(0);
    });

    it("observes below-the-fold sections and sets initial opacity via JS only for offscreen targets", () => {
        document.body.innerHTML = `
            <div id="stats-banner" style="top:0"><div class="stat-block">A</div></div>
            <section id="informasi">Info</section>
            <section id="agenda">
              <div class="section-header"><h2>Agenda</h2></div>
              <div class="agenda-filter"><button>Semua</button></div>
              <div class="agenda-grid"><a class="agenda-card" href="/kegiatan/1">Card</a></div>
            </section>
            <div id="layanan" class="pt-6 space-y-6 scroll-mt-24 section-scroll">
              <div>
                <span>FITUR YANG TERSEDIA</span>
                <h2>Layanan HIMATIF</h2>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="service-card">A</div>
                <div class="service-card">B</div>
                <div class="service-card">C</div>
                <div class="service-card">D</div>
              </div>
            </div>
            <section id="galeri">Galeri</section>
        `;

        const stats = document.getElementById("stats-banner");
        stats.getBoundingClientRect = () => ({ top: 100, bottom: 200, left: 0, right: 0, width: 100, height: 100 });
        ["informasi", "galeri"].forEach((id) => {
            const el = document.getElementById(id);
            el.getBoundingClientRect = () => ({ top: 1200, bottom: 1400, left: 0, right: 0, width: 100, height: 200 });
        });
        document.querySelector("#agenda .section-header").getBoundingClientRect = () => ({ top: 1200, bottom: 1250, left: 0, right: 0, width: 100, height: 50 });
        document.querySelector("#agenda .agenda-filter").getBoundingClientRect = () => ({ top: 1300, bottom: 1340, left: 0, right: 0, width: 100, height: 40 });
        document.querySelector("#agenda .agenda-grid").getBoundingClientRect = () => ({ top: 1400, bottom: 1600, left: 0, right: 0, width: 100, height: 200 });
        const layananHeader = document.querySelector("#layanan > div:first-child");
        const layananGrid = document.querySelector("#layanan .grid");
        layananHeader.getBoundingClientRect = () => ({ top: 1200, bottom: 1250, left: 0, right: 0, width: 100, height: 50 });
        layananGrid.getBoundingClientRect = () => ({ top: 1300, bottom: 1500, left: 0, right: 0, width: 100, height: 200 });
        const serviceCards = Array.from(document.querySelectorAll("#layanan .service-card"));

        motion.init();

        expect(MockIntersectionObserver.instances.length).toBe(1);
        const observer = MockIntersectionObserver.instances[0];
        expect(stats.style.opacity).toBe("");
        expect(document.getElementById("informasi").style.opacity).toBe("0");
        expect(layananHeader.style.opacity).toBe("0");
        expect(layananGrid.style.opacity).toBe("");
        expect(serviceCards).toHaveLength(4);
        serviceCards.forEach((card) => expect(card.style.opacity).toBe("0"));
        expect(document.getElementById("galeri").style.opacity).toBe("");
        expect(observer.observe).toHaveBeenCalled();
        const observedTargets = observer.observe.mock.calls.map((c) => c[0]);
        expect(observedTargets).toContain(document.getElementById("informasi"));
        expect(observedTargets).toContain(layananHeader);
        expect(observedTargets).toContain(layananGrid);
        expect(observedTargets).toContain(document.getElementById("galeri"));
        expect(observedTargets).not.toContain(stats);
    });

    it("staggers the four #layanan service cards via createTimeline when the grid intersects", () => {
        document.body.innerHTML = `
          <div id="layanan">
            <div><h2>Layanan HIMATIF</h2></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
              <div class="service-card">A</div>
              <div class="service-card">B</div>
              <div class="service-card">C</div>
              <div class="service-card">D</div>
            </div>
          </div>
        `;
        const layananGrid = document.querySelector("#layanan .grid");
        document.querySelector("#layanan > div:first-child").getBoundingClientRect = () => ({ top: 1200, bottom: 1250, left: 0, right: 0, width: 100, height: 50 });
        layananGrid.getBoundingClientRect = () => ({ top: 1300, bottom: 1500, left: 0, right: 0, width: 100, height: 200 });
        const serviceCards = Array.from(document.querySelectorAll("#layanan .service-card"));

        motion.init();
        serviceCards.forEach((card) => expect(card.style.opacity).toBe("0"));

        const observer = MockIntersectionObserver.instances[0];
        observer.trigger([{ isIntersecting: true, target: layananGrid }]);

        expect(createTimelineMock).toHaveBeenCalledTimes(1);
        expect(timelineAddMock).toHaveBeenCalledTimes(1);
        const [targets, params] = timelineAddMock.mock.calls[0];
        expect(targets).toEqual(serviceCards);
        expect(params).toMatchObject({ y: [14, 0], opacity: [0, 1], duration: 300, ease: "out(3)" });
        expect(staggerMock).toHaveBeenCalledWith(80);

        const tlConfig = createTimelineMock.mock.calls[0][0];
        tlConfig.onComplete();
        serviceCards.forEach((card) => {
            expect(card.style.opacity).toBe("");
            expect(card.style.transform).toBe("");
        });
    });

    it("reveals intersecting section once and unobserves it (no observer deletion)", () => {
        document.body.innerHTML = `<section id="informasi">Info</section>`;
        const info = document.getElementById("informasi");
        info.getBoundingClientRect = () => ({ top: 1200, bottom: 1400, left: 0, right: 0, width: 100, height: 200 });

        motion.init();
        const observer = MockIntersectionObserver.instances[0];
        expect(motion.scrollObservers.has(observer)).toBe(true);

        observer.trigger([{ isIntersecting: true, target: info }]);

        expect(observer.unobserve).toHaveBeenCalledWith(info);
        expect(motion.scrollObservers.has(observer)).toBe(true);
        expect(animateMock).toHaveBeenCalledTimes(1);
        const [target, params] = animateMock.mock.calls[0];
        expect(target).toBe(info);
        expect(params).toMatchObject({ opacity: [0, 1], y: [14, 0], duration: 300, ease: "out(3)" });
        expect(params).not.toHaveProperty("easing");

        params.onComplete();
        expect(info.style.opacity).toBe("");
        expect(info.style.transform).toBe("");
    });

    it("does not block later sections after first reveal (per-element tracking)", () => {
        document.body.innerHTML = `
            <section id="informasi">Info</section>
            <section id="layanan">Layanan</section>
        `;
        const info = document.getElementById("informasi");
        const layanan = document.getElementById("layanan");
        info.getBoundingClientRect = () => ({ top: 1200, bottom: 1300, left: 0, right: 0, width: 100, height: 100 });
        layanan.getBoundingClientRect = () => ({ top: 1600, bottom: 1700, left: 0, right: 0, width: 100, height: 100 });

        motion.init();
        const observer = MockIntersectionObserver.instances[0];

        observer.trigger([{ isIntersecting: true, target: info }]);
        observer.trigger([{ isIntersecting: true, target: layanan }]);

        expect(animateMock).toHaveBeenCalledTimes(2);
        expect(animateMock.mock.calls[0][0]).toBe(info);
        expect(animateMock.mock.calls[1][0]).toBe(layanan);
    });

    it("animates stagger children with timeline.add(targets, params) v5 signature", () => {
        document.body.innerHTML = `
          <section id="agenda">
            <div class="agenda-grid">
              <a class="agenda-card" href="/kegiatan/1">A</a>
              <a class="agenda-card" href="/informasi/2">B</a>
            </div>
          </section>
        `;
        const grid = document.querySelector("#agenda .agenda-grid");
        grid.getBoundingClientRect = () => ({ top: 1200, bottom: 1600, left: 0, right: 0, width: 100, height: 400 });
        const cards = Array.from(grid.querySelectorAll(".agenda-card"));
        cards.forEach((c) => (c.getBoundingClientRect = () => ({ top: 1200, bottom: 1300, left: 0, right: 0, width: 100, height: 100 })));

        motion.init();
        const observer = MockIntersectionObserver.instances[0];
        observer.trigger([{ isIntersecting: true, target: grid }]);

        expect(createTimelineMock).toHaveBeenCalled();
        expect(timelineAddMock).toHaveBeenCalled();
        const [targets, params] = timelineAddMock.mock.calls[0];
        expect(Array.isArray(targets)).toBe(true);
        expect(targets).toHaveLength(2);
        expect(params).toMatchObject({ opacity: [0, 1], y: [14, 0], ease: "out(3)" });
        expect(params).not.toHaveProperty("targets");
        expect(params).not.toHaveProperty("easing");

        const tlConfig = createTimelineMock.mock.calls[0][0];
        tlConfig.onComplete();
        cards.forEach((card) => {
            expect(card.style.opacity).toBe("");
            expect(card.style.transform).toBe("");
        });
    });

    it("playHeroEntrance uses v5 timeline.add(targets, params) and clears inline styles", () => {
        document.body.innerHTML = `
            <div class="period-badge"><span class="dot"></span>Periode</div>
            <h1 class="hero-title">Title</h1>
            <p class="hero-description">Desc</p>
            <div class="hero-cta"><button><span>Go</span><span>→</span></button></div>
        `;

        motion.playHeroEntrance();

        expect(createTimelineMock).toHaveBeenCalled();
        expect(timelineAddMock).toHaveBeenCalled();
        const [targets, params] = timelineAddMock.mock.calls[0];
        expect(Array.isArray(targets)).toBe(true);
        expect(targets.length).toBe(4);
        expect(params).toMatchObject({ opacity: [0, 1], y: [12, 0], ease: "out(3)", duration: 300 });
        expect(params).not.toHaveProperty("targets");
        expect(params).not.toHaveProperty("easing");
        expect(staggerMock).toHaveBeenCalledWith(55);

        const tlConfig = createTimelineMock.mock.calls[0][0];
        tlConfig.onComplete();
        targets.forEach((el) => {
            expect(el.style.opacity).toBe("");
            expect(el.style.transform).toBe("");
        });
    });

    it("playHeroEntrance skips when reduced motion is preferred or already animated", () => {
        installMatchMedia(true);
        document.body.innerHTML = '<h1 class="hero-title">Title</h1>';
        motion.playHeroEntrance();
        expect(createTimelineMock).not.toHaveBeenCalled();

        installMatchMedia(false);
        motion = new HomeMotion();
        motion.heroAnimated = true;
        motion.playHeroEntrance();
        expect(createTimelineMock).not.toHaveBeenCalled();
    });

    it("setupMegaphoneFloat animates wrapper without forcing display inline-block", () => {
        document.body.innerHTML = `<div class="megaphone-wrapper hidden md:flex"></div>`;
        const el = document.querySelector(".megaphone-wrapper");
        motion.setupMegaphoneFloat();

        expect(animateMock).toHaveBeenCalledWith(el, expect.objectContaining({
            y: [-6, 6],
            rotate: [-1, 1],
            duration: 3200,
            ease: "inOut(2)",
            loop: true,
            alternate: true,
        }));
        expect(el.style.display).toBe("");
    });

    it("setupHeroPhotoDrift uses subtle scale/long duration and ease inOut(1)", () => {
        document.body.innerHTML = `<img class="hero-photo-drift" />`;
        const el = document.querySelector(".hero-photo-drift");
        motion.setupHeroPhotoDrift();

        expect(animateMock).toHaveBeenCalledWith(el, expect.objectContaining({
            scale: [1, 1.045],
            duration: 14000,
            ease: "inOut(1)",
            loop: true,
            alternate: true,
        }));
    });

    it("setupPeriodPulse uses subtle non-glowing pulse config", () => {
        document.body.innerHTML = `<div class="period-badge"><span class="dot"></span>Periode</div>`;
        motion._setupPeriodPulse();
        const dot = document.querySelector(".period-badge span:first-child");
        expect(animateMock).toHaveBeenCalledWith(dot, expect.objectContaining({
            scale: [1, 1.25],
            opacity: [1, 0.5],
            duration: 1800,
            ease: "inOut(2)",
            loop: true,
            alternate: true,
        }));
    });

    it("setupCTAArrowMicrointeraction binds hover/focus and destroy removes them", () => {
        document.body.innerHTML = `
            <div class="hero-cta"><button><span>Text</span><span class="arrow">→</span></button></div>
        `;
        const button = document.querySelector(".hero-cta button");
        const arrow = document.querySelector(".arrow");
        const addSpy = vi.spyOn(button, "addEventListener");
        const removeSpy = vi.spyOn(button, "removeEventListener");

        motion.setupCTAArrowMicrointeraction();

        expect(addSpy).toHaveBeenCalledWith("mouseenter", expect.any(Function));
        expect(addSpy).toHaveBeenCalledWith("mouseleave", expect.any(Function));
        expect(addSpy).toHaveBeenCalledWith("focusin", expect.any(Function));
        expect(addSpy).toHaveBeenCalledWith("focusout", expect.any(Function));

        button.dispatchEvent(new Event("mouseenter"));
        expect(animateMock).toHaveBeenCalledWith(arrow, expect.objectContaining({ x: 5, duration: 180, ease: "out(3)" }));

        motion.destroy();
        expect(removeSpy).toHaveBeenCalledWith("mouseenter", expect.any(Function));
        expect(removeSpy).toHaveBeenCalledWith("mouseleave", expect.any(Function));
        expect(removeSpy).toHaveBeenCalledWith("focusin", expect.any(Function));
        expect(removeSpy).toHaveBeenCalledWith("focusout", expect.any(Function));
    });

    it("revealAgenda reveals visible filtered cards and clears inline styles after completion", () => {
        document.body.innerHTML = `
          <section id="agenda">
            <div class="agenda-grid">
              <a class="agenda-card" href="/kegiatan/1" style="opacity: 0;">A</a>
              <a class="agenda-card" href="/informasi/2" style="opacity: 0;">B</a>
            </div>
          </section>
        `;
        const cards = Array.from(document.querySelectorAll(".agenda-card"));
        cards.forEach((card) => {
            Object.defineProperty(card, "offsetParent", { value: document.body, configurable: true });
            card.getBoundingClientRect = () => ({ top: 1200, bottom: 1300, left: 0, right: 0, width: 100, height: 100 });
        });

        motion.revealAgenda();

        expect(createTimelineMock).toHaveBeenCalled();
        const [targets, params] = timelineAddMock.mock.calls.at(-1);
        expect(targets).toHaveLength(2);
        expect(params).toMatchObject({ opacity: [0, 1], y: [14, 0], ease: "out(3)" });

        const tlConfig = createTimelineMock.mock.calls.at(-1)[0];
        tlConfig.onComplete();
        cards.forEach((card) => {
            expect(card.style.opacity).toBe("");
            expect(card.style.transform).toBe("");
        });
    });

    it("revealAgenda clears inline styles without a timeline when reduced motion is preferred", () => {
        installMatchMedia(true);
        document.body.innerHTML = `
          <section id="agenda">
            <div class="agenda-grid">
              <a class="agenda-card" href="/kegiatan/1" style="opacity: 0; transform: translateY(14px);">A</a>
              <a class="agenda-card" href="/informasi/2" style="opacity: 0; transform: translateY(14px);">B</a>
            </div>
          </section>
        `;
        const cards = Array.from(document.querySelectorAll(".agenda-card"));

        motion.revealAgenda();

        expect(createTimelineMock).not.toHaveBeenCalled();
        cards.forEach((card) => {
            expect(card.style.opacity).toBe("");
            expect(card.style.transform).toBe("");
        });
    });

    it("destroy cancels active instances, removes targets, disconnects observers, and clears inline styles", () => {
        document.body.innerHTML = `
            <div class="period-badge" style="opacity: 0; transform: translateY(12px);"><span></span></div>
            <h1 class="hero-title" style="opacity: 0;">T</h1>
            <div class="hero-cta"><button><span>Go</span><span class="arrow">→</span></button></div>
            <section id="informasi" style="opacity: 0;">Info</section>
            <div id="layanan">
              <div style="opacity: 0; transform: translateY(14px);"><h2>Layanan</h2></div>
              <div class="grid" style="opacity: 0; transform: translateY(14px);">
                <div class="service-card" style="opacity: 0; transform: translateY(14px);">A</div>
              </div>
            </div>
        `;
        const info = document.getElementById("informasi");
        info.getBoundingClientRect = () => ({ top: 1200, bottom: 1300, left: 0, right: 0, width: 100, height: 100 });

        motion.init();
        const observer = MockIntersectionObserver.instances[0];
        motion.playHeroEntrance();
        motion.setupCTAArrowMicrointeraction();

        motion.destroy();

        expect(observer.disconnect).toHaveBeenCalled();
        expect(motion.scrollObservers.size).toBe(0);
        expect(removeMock).toHaveBeenCalled();
        expect(document.querySelector(".period-badge").style.opacity).toBe("");
        expect(document.querySelector(".period-badge").style.transform).toBe("");
        expect(document.querySelector(".hero-title").style.opacity).toBe("");
        expect(document.getElementById("informasi").style.opacity).toBe("");
        expect(document.querySelector("#layanan > div:first-child").style.opacity).toBe("");
        expect(document.querySelector("#layanan > div:first-child").style.transform).toBe("");
        expect(document.querySelector("#layanan .grid").style.opacity).toBe("");
        expect(document.querySelector("#layanan .service-card").style.opacity).toBe("");
        expect(document.querySelector("#layanan .service-card").style.transform).toBe("");
        expect(motion.activeInstances.size).toBe(0);
        expect(motion.activeTargets.size).toBe(0);
    });
});

describe("Dashboard.vue motion integration", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        MockIntersectionObserver.instances = [];
        installMatchMedia(false);
        installIntersectionObserver();
        globalThis.route = (name) => `/${name}`;
    });

    it("renders homepage sections and has no hardcoded opacity:0 styles in template output", async () => {
        const wrapper = mountDashboard();
        await wrapper.vm.$nextTick();

        const html = wrapper.html();
        expect(html).not.toContain('style="opacity: 0;"');
        expect(html).not.toContain("style=\"opacity:0;\"");

        expect(wrapper.find("#stats-banner").exists()).toBe(true);
        expect(wrapper.find("#informasi").exists()).toBe(true);
        expect(wrapper.find("#agenda").exists()).toBe(true);
        expect(wrapper.find("#layanan").exists()).toBe(true);
        expect(wrapper.find("#galeri").exists()).toBe(true);

        ["#stats-banner", "#informasi", "#agenda", "#layanan", "#galeri"].forEach((selector) => {
            const el = wrapper.find(selector).element;
            expect(el.style.opacity).not.toBe("0");
        });
    });
});
