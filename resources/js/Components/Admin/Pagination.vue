<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <nav v-if="links.length > 3" class="admin-pagination" aria-label="Navigasi halaman">
        <template v-for="(link, index) in links" :key="index">
            <Link
                v-if="link.url"
                :href="link.url"
                class="admin-pagination-link"
                :class="{ active: link.active }"
                v-html="link.label"
            />
            <span
                v-else
                class="admin-pagination-link disabled"
                aria-disabled="true"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
