import { animate } from 'animejs/animation';
import { stagger } from 'animejs/utils';

/**
 * Check whether the user/environment prefers reduced motion.
 *
 * @returns {boolean}
 */
export function prefersReducedMotion() {
    return (
        typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/**
 * Remove inline properties applied during an animation pass.
 *
 * @param {HTMLElement | null | undefined} element
 */
export function clearElementAnimationStyles(element) {
    if (!element?.style) {
        return;
    }

    element.style.removeProperty('opacity');
    element.style.removeProperty('transform');
}

/**
 * Animate a group of elements with a subtle fade + directional entrance.
 *
 * @param {Iterable<HTMLElement> | ArrayLike<HTMLElement> | null | undefined} elements
 * @param {Object} [options]
 * @param {number} [options.y=10]
 * @param {number} [options.x=0]
 * @param {number} [options.duration=240]
 * @param {number} [options.staggerMs=0]
 * @param {number} [options.startDelay=0]
 * @param {string} [options.ease='out(3)']
 * @returns {import('animejs/animation').JSAnimation | null}
 */
export function animateFadeStagger(elements, options = {}) {
    const targets = Array.from(elements || []).filter(Boolean);
    if (!targets.length || prefersReducedMotion()) {
        targets.forEach(clearElementAnimationStyles);
        return null;
    }

    const {
        y = 10,
        x = 0,
        duration = 240,
        staggerMs = 0,
        startDelay = 0,
        ease = 'out(3)',
    } = options;

    const params = {
        opacity: [0, 1],
        duration,
        delay: staggerMs > 0 ? stagger(staggerMs, { start: startDelay }) : startDelay,
        ease,
        onComplete: () => {
            targets.forEach(clearElementAnimationStyles);
        },
    };

    if (y !== 0) {
        params.y = [y, 0];
    }

    if (x !== 0) {
        params.x = [x, 0];
    }

    return animate(targets, params);
}

/**
 * Smoothly count a numeric KPI value up or down toward its target.
 *
 * @param {Object} config
 * @param {number} config.from
 * @param {number} config.to
 * @param {number} [config.duration=480]
 * @param {(value: number) => void} config.onUpdate
 * @param {() => void} [config.onComplete]
 * @returns {import('animejs/animation').JSAnimation | null}
 */
export function animateNumericValue({ from, to, duration = 480, onUpdate, onComplete }) {
    const startValue = Number(from ?? 0);
    const targetValue = Number(to ?? 0);

    if (
        Number.isNaN(startValue)
        || Number.isNaN(targetValue)
        || startValue === targetValue
        || prefersReducedMotion()
    ) {
        onUpdate(Number.isNaN(targetValue) ? 0 : targetValue);
        onComplete?.();
        return null;
    }

    const counterState = { value: startValue };

    return animate(counterState, {
        value: [startValue, targetValue],
        duration,
        ease: 'out(3)',
        onUpdate: () => {
            onUpdate(Math.round(counterState.value));
        },
        onComplete: () => {
            onUpdate(targetValue);
            onComplete?.();
        },
    });
}
