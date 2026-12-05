<script setup>
import { animate } from 'animejs/animation';

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const enter = (element, done) => {
    if (prefersReducedMotion()) {
        done();
        return;
    }

    animate(element, {
        opacity: [0, 1],
        y: [12, 0],
        duration: 220,
        ease: 'out(3)',
        onComplete: () => {
            element.style.removeProperty('opacity');
            element.style.removeProperty('transform');
            done();
        },
    });
};

const leave = (element, done) => {
    if (prefersReducedMotion()) {
        done();
        return;
    }

    animate(element, {
        opacity: [1, 0],
        y: [0, -8],
        duration: 160,
        ease: 'in(2)',
        onComplete: done,
    });
};
</script>

<template>
    <Transition :css="false" @enter="enter" @leave="leave">
        <slot />
    </Transition>
</template>
