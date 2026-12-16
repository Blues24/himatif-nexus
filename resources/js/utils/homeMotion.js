import { animate } from 'animejs/animation';
import { createTimeline } from 'animejs/timeline';
import { stagger, remove } from 'animejs/utils';

/**
 * Returns true if the user prefers reduced motion.
 * Guards against SSR/Vitest happy-dom by checking window.matchMedia exists.
 */
export function prefersReducedMotion() {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

const HERO_SELECTORS = ['.period-badge', '.hero-title', '.hero-description', '.hero-cta'];

const REVEAL_TARGETS = [
    { selector: '#stats-banner', staggerChildren: '.stat-block' },
    { selector: '#informasi' },
    { selector: '#agenda .section-header' },
    { selector: '#agenda .agenda-filter', staggerChildren: 'button' },
    { selector: '#agenda .agenda-grid', staggerChildren: '.agenda-card' },
    { selector: '#layanan > div:first-child' },
    { selector: '#layanan .grid', staggerChildren: '.service-card' },
    { selector: '#galeri', noHide: true },
];

/**
 * Motion controller for the HIMATIF POLINDRA homepage.
 * Handles hero animations, scroll-triggered reveals, and cleanup.
 */
export class HomeMotion {
    constructor() {
        this.timeline = null;
        this.scrollObservers = new Set();
        this.activeInstances = new Set();
        this.activeTargets = new Set();
        this.revealedTargets = new WeakSet();
        this.heroAnimated = false;
        this.ctaHandlers = null;
        this.ctaButton = null;
    }

    /**
     * Initialize all animations.
     * Call after component mounted (nextTick).
     */
    init() {
        if (prefersReducedMotion()) {
            return;
        }

        if (typeof window === 'undefined' || typeof IntersectionObserver === 'undefined') {
            return;
        }

        this._setupScrollObserver();
    }

    _trackInstance(instance) {
        if (instance) {
            this.activeInstances.add(instance);
        }
        return instance;
    }

    _trackTarget(target) {
        if (!target) return target;
        if (Array.isArray(target)) {
            target.forEach((t) => t && this.activeTargets.add(t));
        } else if (typeof target === 'string') {
            document.querySelectorAll(target).forEach((t) => this.activeTargets.add(t));
        } else if (target && typeof target === 'object' && typeof target.length === 'number' && !target.nodeType) {
            Array.from(target).forEach((t) => t && this.activeTargets.add(t));
        } else {
            this.activeTargets.add(target);
        }
        return target;
    }

    _isInViewport(el) {
        const rect = el.getBoundingClientRect();
        return rect.top < window.innerHeight * 0.92 && rect.bottom > 0;
    }

    _getRevealChildren(target, childSelector) {
        if (!childSelector) return [];
        return Array.from(target.querySelectorAll(childSelector)).filter((el) => this._shouldAnimate(el));
    }

    _setupScrollObserver() {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        this._revealElement(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.15 }
        );

        this.scrollObservers.add(observer);

        REVEAL_TARGETS.forEach(({ selector, staggerChildren, noHide }) => {
            const el = document.querySelector(selector);
            if (!el || this.revealedTargets.has(el)) return;

            // Store stagger config for reveal time
            if (staggerChildren) {
                el.__homeMotionStagger = staggerChildren;
            }

            if (this._isInViewport(el)) {
                // Already visible on mount: reveal immediately without waiting for scroll
                this._markRevealed(el);
                return;
            }

            // Offscreen: set initial opacity via JS right before observing
            if (!noHide) {
                const children = this._getRevealChildren(el, staggerChildren);
                if (children.length > 0) {
                    children.forEach((child) => {
                        child.style.opacity = '0';
                        this._trackTarget(child);
                    });
                } else {
                    el.style.opacity = '0';
                    this._trackTarget(el);
                }
            } else {
                this._trackTarget(el);
            }

            observer.observe(el);
        });
    }

    _markRevealed(el) {
        this.revealedTargets.add(el);
        // Ensure no leftover hidden inline styles
        el.style.opacity = '';
        el.style.transform = '';
        const children = el.querySelectorAll('[style]');
        children.forEach((child) => {
            // only clear motion-related inline styles we may have set
            if (child.style.opacity === '0') {
                child.style.opacity = '';
            }
        });
    }

    /**
     * Reveal an element with optional staggered children animations.
     */
    _revealElement(target) {
        if (!target || this.revealedTargets.has(target)) return;
        this.revealedTargets.add(target);

        const staggerChildren = target.__homeMotionStagger;
        const children = this._getRevealChildren(target, staggerChildren);

        if (children.length > 0) {
            this._trackTarget(children);
            const tl = createTimeline({
                autoplay: true,
                onComplete: () => {
                    children.forEach((el) => {
                        el.style.opacity = '';
                        el.style.transform = '';
                    });
                    target.style.opacity = '';
                    target.style.transform = '';
                },
            });
            this._trackInstance(tl);
            tl.add(children, {
                y: [14, 0],
                opacity: [0, 1],
                duration: 300,
                ease: 'out(3)',
                delay: stagger(80),
            });
            return;
        }

        this._trackTarget(target);
        const anim = animate(target, {
            y: [14, 0],
            opacity: [0, 1],
            duration: 300,
            ease: 'out(3)',
            onComplete: () => {
                target.style.opacity = '';
                target.style.transform = '';
            },
        });
        this._trackInstance(anim);
    }

    /**
     * Check if element should be animated (not hidden by filter).
     */
    _shouldAnimate(element) {
        if (!element) return false;
        if (typeof window === 'undefined' || typeof window.getComputedStyle !== 'function') return true;
        const style = window.getComputedStyle(element);
        if (style.display === 'none' || style.visibility === 'hidden') return false;
        return true;
    }

    /**
     * Play hero entrance timeline.
     * Only hides hero entrance elements right before starting the timeline.
     */
    playHeroEntrance() {
        if (prefersReducedMotion() || this.heroAnimated) return;
        if (typeof window === 'undefined' || typeof document === 'undefined') return;

        const elements = HERO_SELECTORS.map((selector) => document.querySelector(selector)).filter(Boolean);
        if (elements.length === 0) return;

        this.heroAnimated = true;
        this._trackTarget(elements);

        // Hide only right before starting timeline
        elements.forEach((el) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(12px)';
        });

        const tl = createTimeline({
            autoplay: true,
            onComplete: () => {
                elements.forEach((el) => {
                    el.style.opacity = '';
                    el.style.transform = '';
                });
            },
        });
        this._trackInstance(tl);
        this.timeline = tl;

        tl.add(elements, {
            y: [12, 0],
            opacity: [0, 1],
            duration: 300,
            ease: 'out(3)',
            delay: stagger(55),
        });

        // Setup live period indicator pulse
        this._setupPeriodPulse();
    }

    /**
     * Setup subtle pulse animation for the period indicator dot.
     */
    _setupPeriodPulse() {
        const periodDot = document.querySelector('.period-badge span:first-child');
        if (!periodDot || prefersReducedMotion()) return;

        this._trackTarget(periodDot);
        const anim = animate(periodDot, {
            scale: [1, 1.25],
            opacity: [1, 0.5],
            duration: 1800,
            ease: 'inOut(2)',
            loop: true,
            alternate: true,
        });
        this._trackInstance(anim);
    }

    /**
     * Setup floating animation for megaphone illustration wrapper.
     */
    setupMegaphoneFloat() {
        if (prefersReducedMotion()) return;
        if (typeof document === 'undefined') return;

        const megaphoneWrapper = document.querySelector('.megaphone-wrapper');
        if (!megaphoneWrapper) return;

        // DO NOT set display inline-block; CSS flex handles transforms natively.
        this._trackTarget(megaphoneWrapper);
        const anim = animate(megaphoneWrapper, {
            y: [-6, 6],
            rotate: [-1, 1],
            duration: 3200,
            ease: 'inOut(2)',
            loop: true,
            alternate: true,
        });
        this._trackInstance(anim);
    }

    /**
     * Setup subtle scale drift for hero photo background.
     */
    setupHeroPhotoDrift() {
        if (prefersReducedMotion()) return;
        if (typeof document === 'undefined') return;

        const heroPhoto = document.querySelector('.hero-photo-drift');
        if (!heroPhoto) return;

        this._trackTarget(heroPhoto);
        const anim = animate(heroPhoto, {
            scale: [1, 1.045],
            duration: 14000,
            ease: 'inOut(1)',
            loop: true,
            alternate: true,
        });
        this._trackInstance(anim);
    }

    /**
     * Setup CTA arrow micro-interaction on hover/focus.
     */
    setupCTAArrowMicrointeraction() {
        if (prefersReducedMotion()) return;
        if (typeof document === 'undefined') return;

        const primaryBtn = document.querySelector('.hero-cta button:first-child');
        if (!primaryBtn) return;

        const arrow = primaryBtn.querySelector('span:last-child');
        if (!arrow) return;

        let hoverAnimation = null;

        const onEnter = () => {
            if (hoverAnimation && typeof hoverAnimation.cancel === 'function') {
                hoverAnimation.cancel();
            }
            this._trackTarget(arrow);
            hoverAnimation = animate(arrow, {
                x: 5,
                duration: 180,
                ease: 'out(3)',
            });
            this._trackInstance(hoverAnimation);
        };

        const onLeave = () => {
            if (hoverAnimation && typeof hoverAnimation.cancel === 'function') {
                hoverAnimation.cancel();
            }
            this._trackTarget(arrow);
            hoverAnimation = animate(arrow, {
                x: 0,
                duration: 180,
                ease: 'out(3)',
            });
            this._trackInstance(hoverAnimation);
        };

        primaryBtn.addEventListener('mouseenter', onEnter);
        primaryBtn.addEventListener('mouseleave', onLeave);
        primaryBtn.addEventListener('focusin', onEnter);
        primaryBtn.addEventListener('focusout', onLeave);

        this.ctaButton = primaryBtn;
        this.ctaHandlers = {
            mouseenter: onEnter,
            mouseleave: onLeave,
            focusin: onEnter,
            focusout: onLeave,
        };
    }

    /**
     * Reveal agenda section (scroll or filter triggered).
     * Safe when called after filter changes: never leaves visible cards at opacity 0.
     */
    revealAgenda() {
        if (typeof document === 'undefined') return;

        if (prefersReducedMotion()) {
            document.querySelectorAll('.agenda-card').forEach((card) => {
                card.style.opacity = '';
                card.style.transform = '';
            });
            return;
        }

        const agendaSection = document.querySelector('#agenda');
        if (!agendaSection) return;

        const cards = Array.from(agendaSection.querySelectorAll('.agenda-card'));
        const visibleCards = cards.filter((card) => this._shouldAnimate(card) && card.offsetParent !== null);

        // If cards are already visible/revealed, just ensure no leftover hidden inline styles.
        if (visibleCards.length === 0) {
            cards.forEach((card) => {
                if (card.offsetParent !== null) {
                    card.style.opacity = '';
                    card.style.transform = '';
                }
            });
            return;
        }

        // If they were hidden by JS (opacity 0) but are now visible due to filter, animate them in.
        const hiddenVisibleCards = visibleCards.filter((card) => card.style.opacity === '0' || this.revealedTargets.has(card) === false);
        if (hiddenVisibleCards.length === 0) {
            visibleCards.forEach((card) => {
                card.style.opacity = '';
                card.style.transform = '';
            });
            return;
        }

        hiddenVisibleCards.forEach((card) => {
            this._trackTarget(card);
            card.style.opacity = '0';
        });

        const tl = createTimeline({
            autoplay: true,
            onComplete: () => {
                hiddenVisibleCards.forEach((card) => {
                    card.style.opacity = '';
                    card.style.transform = '';
                });
            },
        });
        this._trackInstance(tl);
        tl.add(hiddenVisibleCards, {
            y: [14, 0],
            opacity: [0, 1],
            duration: 260,
            ease: 'out(3)',
            delay: stagger(60),
        });

        hiddenVisibleCards.forEach((card) => this.revealedTargets.add(card));
    }

    /**
     * Cleanup all animations and observers.
     * Call on component unmount.
     */
    destroy() {
        // Cancel tracked instances (timelines/animations)
        this.activeInstances.forEach((instance) => {
            try {
                if (instance && typeof instance.cancel === 'function') {
                    instance.cancel();
                } else if (instance && typeof instance.pause === 'function') {
                    instance.pause();
                }
            } catch (e) {
                // ignore cleanup errors
            }
        });
        this.activeInstances.clear();

        // Remove animations from tracked targets
        this.activeTargets.forEach((target) => {
            try {
                remove(target);
            } catch (e) {
                // Element may already be removed from DOM
            }
        });
        this.activeTargets.clear();

        // Disconnect observers (only here)
        this.scrollObservers.forEach((observer) => {
            try {
                observer.disconnect();
            } catch (e) {
                // Observer may already be disconnected
            }
        });
        this.scrollObservers.clear();

        // Remove CTA hover/focus listeners
        if (this.ctaButton && this.ctaHandlers) {
            Object.entries(this.ctaHandlers).forEach(([event, handler]) => {
                this.ctaButton.removeEventListener(event, handler);
            });
        }
        this.ctaButton = null;
        this.ctaHandlers = null;

        // Clear inline styles on potentially animated elements
        if (typeof document !== 'undefined') {
            const elementsToReset = document.querySelectorAll(
                '.period-badge, .hero-title, .hero-description, .hero-cta, .hero-cta span, ' +
                '#stats-banner, #stats-banner .stat-block, #informasi, #agenda .section-header, #agenda .agenda-filter, #agenda .agenda-filter button, ' +
                '#agenda .agenda-grid, #agenda .agenda-card, #layanan > div:first-child, #layanan .grid, #layanan .service-card, #galeri, .megaphone-wrapper, .hero-photo-drift'
            );
            elementsToReset.forEach((el) => {
                el.style.opacity = '';
                el.style.transform = '';
            });
        }

        this.timeline = null;
        this.heroAnimated = false;
    }
}

/**
 * Convenience function to initialize home motion.
 * Returns the controller instance.
 */
export function initHomeMotion() {
    const controller = new HomeMotion();
    controller.init();
    return controller;
}
