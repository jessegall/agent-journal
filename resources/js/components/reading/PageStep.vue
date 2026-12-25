<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { ReadingLinkData } from "@/generated/types/core";

/**
 * A step to the page before or after the one that is read, by its name.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    page: ReadingLinkData;
}>();
</script>

<template>
    <Link
        :href="page.href"
        preserve-state
        class="flex min-w-0 flex-col gap-1 rounded-card border border-border-2 px-4 py-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
        data-page-step
    >
        <span class="text-small leading-4.5 text-text-3">{{ label }}</span>
        <span class="text-body leading-5 font-medium [overflow-wrap:anywhere] text-text">{{ page.label }}</span>
    </Link>
</template>
