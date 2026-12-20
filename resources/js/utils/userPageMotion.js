import { animate } from 'animejs/animation';
import { remove } from 'animejs/utils';
import { prefersReducedMotion } from '@/utils/homeMotion';

export const USER_PAGE_FADE_DURATION = 220;

/**
 * Clears inline animation styles left by the page fade transition.
 *
 * @param {HTMLElement[]} elements
 */
export function clearPageFadeStyles(elements) {
    for (const element of elements) {
        if (!element || !element.style) {
            continue;
        }
        element.style.opacity = '';
        element.style.willChange = '';
    }
}

/**
 * Creates a lightweight fade-in controller for user-facing page content.
 * Keeps navbar/footer steady, respects reduced motion, and cleans up on unmount.
 */
export function createUserPageFadeController() {
    let activeAnimation = null;
    let activeTargets = [];

    const destroy = () => {
        if (activeAnimation && typeof activeAnimation.cancel === 'function') {
            activeAnimation.cancel();
        }
        if (activeTargets.length > 0) {
            remove(activeTargets);
            clearPageFadeStyles(activeTargets);
        }
        activeAnimation = null;
        activeTargets = [];
    };

    const enter = (elements) => {
        destroy();

        const targets = (Array.isArray(elements) ? elements : [elements]).filter(Boolean);
        if (targets.length === 0) {
            return null;
        }

        if (prefersReducedMotion()) {
            clearPageFadeStyles(targets);
            return null;
        }

        activeTargets = targets;
        for (const element of targets) {
            if (element.style) {
                element.style.willChange = 'opacity';
            }
        }

        activeAnimation = animate(targets, {
            opacity: [0, 1],
            duration: USER_PAGE_FADE_DURATION,
            ease: 'out(3)',
            onComplete: () => {
                clearPageFadeStyles(targets);
                activeAnimation = null;
                activeTargets = [];
            },
        });

        return activeAnimation;
    };

    return {
        enter,
        destroy,
    };
}
