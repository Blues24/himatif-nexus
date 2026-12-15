<script setup>
import { nextTick, onUnmounted, ref, watch } from 'vue';
import { animate } from 'animejs/animation';
import "bootstrap/dist/css/bootstrap.min.css";
import "bootstrap-icons/font/bootstrap-icons.css";
import "../../css/admin-custom.css";
import Sidebar from "@/Components/Admin/Sidebar.vue";
import { clearElementAnimationStyles, prefersReducedMotion } from "@/Components/Admin/adminMotion";
import { Head, usePage } from "@inertiajs/vue3";

const mobileMenuOpen = ref(false);
const page = usePage();
const confirmDialog = ref(null);
let resolveConfirmation = null;
let confirmAnimations = [];
let confirmTransitionId = 0;

const stopConfirmAnimations = (element) => {
    confirmTransitionId += 1;
    confirmAnimations.forEach((anim) => anim?.cancel());
    confirmAnimations = [];
    if (element) {
        clearElementAnimationStyles(element);
        clearElementAnimationStyles(element.querySelector('.admin-confirm-dialog'));
    }
};

const runConfirmTransition = (element, { isEntering, done }) => {
    stopConfirmAnimations(element);
    const transitionId = confirmTransitionId;

    if (prefersReducedMotion()) {
        done();
        return;
    }

    const panel = element.querySelector('.admin-confirm-dialog');
    let pending = panel ? 2 : 1;
    const handlePieceDone = (targetEl) => {
        if (transitionId !== confirmTransitionId) {
            return;
        }
        clearElementAnimationStyles(targetEl);
        pending -= 1;
        if (pending === 0) {
            done();
        }
    };

    const backdropAnim = animate(element, {
        opacity: isEntering ? [0, 1] : [1, 0],
        duration: isEntering ? 160 : 140,
        ease: isEntering ? 'out(3)' : 'in(2)',
        onComplete: () => handlePieceDone(element),
    });
    confirmAnimations.push(backdropAnim);

    if (panel) {
        const panelAnim = animate(panel, {
            opacity: isEntering ? [0, 1] : [1, 0],
            y: isEntering ? [10, 0] : [0, 6],
            scale: isEntering ? [0.97, 1] : [1, 0.98],
            duration: isEntering ? 200 : 140,
            ease: isEntering ? 'out(3)' : 'in(2)',
            onComplete: () => handlePieceDone(panel),
        });
        confirmAnimations.push(panelAnim);
    }
};

const enterConfirmDialog = (element, done) => runConfirmTransition(element, { isEntering: true, done });
const leaveConfirmDialog = (element, done) => runConfirmTransition(element, { isEntering: false, done });

const openConfirmation = (event) => {
    if (resolveConfirmation) {
        resolveConfirmation(false);
    }
    resolveConfirmation = event.detail.resolve;
    confirmDialog.value = event.detail;
    nextTick(() => document.querySelector('.admin-confirm-dialog__cancel')?.focus());
};

const closeConfirmation = (confirmed) => {
    resolveConfirmation?.(confirmed);
    resolveConfirmation = null;
    confirmDialog.value = null;
};

window.addEventListener('admin-confirm', openConfirmation);
onUnmounted(() => {
    window.removeEventListener('admin-confirm', openConfirmation);
    stopConfirmAnimations();
    closeConfirmation(false);
});

watch(() => page.url, () => {
    nextTick(() => document.querySelector('.admin-main')?.scrollTo({ top: 0 }));
});

defineProps({
    title: {
        type: String,
        default: "Dashboard",
    },
    subtitle: {
        type: String,
        default: "",
    },
});
</script>

<template>
    <div>
        <Head :title="title" />

        <div class="admin-wrapper">
            <button
                v-if="mobileMenuOpen"
                type="button"
                class="admin-sidebar-backdrop"
                aria-label="Tutup menu navigasi"
                @click="mobileMenuOpen = false"
            />
            <Sidebar :mobile-open="mobileMenuOpen" @close="mobileMenuOpen = false" />

            <!-- Area Konten Utama Kanan -->
            <main class="admin-main">
                <!-- Topbar Header Dinamis -->
                <header
                    class="admin-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4"
                >
                    <div>
                        <button
                            type="button"
                            class="admin-menu-toggle"
                            aria-controls="admin-sidebar"
                            :aria-expanded="mobileMenuOpen"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                        >
                            <span aria-hidden="true">☰</span>
                            <span>Menu</span>
                        </button>
                        <slot name="header">
                            <h1
                                class="fw-bold mb-1"
                                style="font-size: 24px; color: #111827"
                            >
                                {{ title }}
                            </h1>
                            <p
                                v-if="subtitle"
                                class="mb-0"
                                style="font-size: 13.5px; color: #6b7280"
                            >
                                {{ subtitle }}
                            </p>
                        </slot>
                    </div>

                    <!-- Slot untuk tombol kanan atas -->
                    <div class="d-flex align-items-center gap-2">
                        <slot name="actions" />
                    </div>
                </header>

                <div v-if="page.props.flash?.success" class="admin-flash success" role="status">
                    {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="admin-flash error" role="alert">
                    {{ page.props.flash.error }}
                </div>

                <Transition
                    :css="false"
                    @enter="enterConfirmDialog"
                    @enter-cancelled="stopConfirmAnimations"
                    @leave="leaveConfirmDialog"
                    @leave-cancelled="stopConfirmAnimations"
                >
                <div v-if="confirmDialog" class="admin-confirm-backdrop" @click.self="closeConfirmation(false)" @keydown.esc="closeConfirmation(false)">
                    <section class="admin-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-message" tabindex="-1">
                        <div class="admin-confirm-dialog__mark" :class="`is-${confirmDialog.tone}`" aria-hidden="true">
                            <i class="bi bi-exclamation-lg"></i>
                        </div>
                        <h2 id="admin-confirm-title">{{ confirmDialog.title }}</h2>
                        <p id="admin-confirm-message">{{ confirmDialog.message }}</p>
                        <div class="admin-confirm-dialog__actions">
                            <button type="button" class="admin-button secondary admin-confirm-dialog__cancel" @click="closeConfirmation(false)">Batal</button>
                            <button type="button" class="admin-button" :class="confirmDialog.tone === 'danger' ? 'danger' : 'primary'" @click="closeConfirmation(true)">{{ confirmDialog.confirmLabel }}</button>
                        </div>
                    </section>
                </div>
                </Transition>

                <!-- Isi Konten Halaman -->
                <slot />
            </main>
        </div>
    </div>
</template>
