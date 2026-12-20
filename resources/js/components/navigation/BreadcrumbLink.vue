<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

/**
 * A step above the open page: a press goes there.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    href: string;
}>();
</script>

<template>
    <Link
        :href="href"
        :title="label"
        class="-mx-1.5 block max-w-43 truncate rounded-control px-1.5 py-0.75 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
        data-breadcrumb-link
    >
        {{ label }}
    </Link>
</template>
