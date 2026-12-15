<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { PageLinkData } from "@/generated/types/core";

/**
 * A column of links to the sections of a page, such as the settings, the open one marked the way the app's sidebar
 * marks the current page.
 */

// ----------[ Setup ]----------

defineProps<{
    links: PageLinkData[];
    label: string;
}>();
</script>

<template>
    <nav class="flex flex-col gap-px" :aria-label="label" data-section-navigation>
        <template v-for="link in links" :key="link.href">
            <Link
                :href="link.href"
                :aria-current="link.isCurrent ? 'page' : undefined"
                class="block truncate rounded-button px-2 py-1.5 text-body text-text-3 hover:bg-hover hover:text-text-2 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-[current=page]:bg-sel aria-[current=page]:font-medium aria-[current=page]:text-text"
            >
                {{ link.label }}
            </Link>
        </template>
    </nav>
</template>
