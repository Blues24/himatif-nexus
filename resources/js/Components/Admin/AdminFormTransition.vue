<script setup>
import { onUnmounted } from 'vue';
import { animate } from 'animejs/animation';
import { clearElementAnimationStyles, prefersReducedMotion } from '@/Components/Admin/adminMotion';

const emit = defineEmits(['after-leave']);
const activeAnimations = new Map();

const stopActiveAnimation = (element) => {
    const current = activeAnimations.get(element);
    if (current) {
        current.cancel();
        activeAnimations.delete(element);
    }
};

const handleEnterCancelled = (element) => {
    stopActiveAnimation(element);
    clearElementAnimationStyles(element);
};

const handleLeaveCancelled = (element) => {
    stopActiveAnimation(element);
    clearElementAnimationStyles(element);
    emit('after-leave');
};

const enter = (element, done) => {
    stopActiveAnimation(element);

    if (prefersReducedMotion()) {
        clearElementAnimationStyles(element);
        done();
        return;
    }

    const anim = animate(element, {
        opacity: [0, 1],
        y: [12, 0],
        duration: 220,
        ease: 'out(3)',
        onComplete: () => {
            if (activeAnimations.get(element) === anim) {
                activeAnimations.delete(element);
            }
            clearElementAnimationStyles(element);
            done();
        },
    });

    activeAnimations.set(element, anim);
};

const leave = (element, done) => {
    stopActiveAnimation(element);

    if (prefersReducedMotion()) {
        clearElementAnimationStyles(element);
        done();
        return;
    }

    const startOpacity = Number.parseFloat(getComputedStyle(element).opacity);
    const initialOpacity = Number.isNaN(startOpacity) ? 1 : startOpacity;

    const anim = animate(element, {
        opacity: [initialOpacity, 0],
        y: [0, -8],
        duration: 160,
        ease: 'in(2)',
        onComplete: () => {
            if (activeAnimations.get(element) === anim) {
                activeAnimations.delete(element);
            }
            clearElementAnimationStyles(element);
            done();
        },
    });

    activeAnimations.set(element, anim);
};

onUnmounted(() => {
    if (activeAnimations.size > 0) {
        for (const [element, anim] of activeAnimations.entries()) {
            anim.cancel();
            clearElementAnimationStyles(element);
        }
        activeAnimations.clear();
    }
    emit('after-leave');
});
</script>

<template>
    <Transition
        :css="false"
        appear
        @enter="enter"
        @enter-cancelled="handleEnterCancelled"
        @leave="leave"
        @leave-cancelled="handleLeaveCancelled"
        @after-leave="emit('after-leave')"
    >
        <slot />
    </Transition>
</template>
