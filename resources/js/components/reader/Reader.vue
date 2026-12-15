<script setup lang="ts">
import { useIntersectionObserver } from "@vueuse/core";
import { ref, useTemplateRef } from "vue";

/**
 * A record's page across the whole width, scrolling: its header on top, then its content with its own padding. The
 * header slot is told to draw the bar once the header scrolls away, or from the start for one that `fills` the whole
 * height with content that scrolls itself.
 */

// ----------[ Setup ]----------

defineProps<{
    fills?: boolean;
}>();

// ----------[ State ]----------

const top = useTemplateRef<HTMLElement>("top");
const isScrolled = ref(false);

// ----------[ Lifecycle ]----------

useIntersectionObserver(top, ([entry]) => (isScrolled.value = entry?.isIntersecting === false));
</script>

<template>
    <div class="h-full" :class="fills ? 'overflow-hidden' : 'overflow-y-auto'">
        <article data-reader class="@container flex flex-col" :class="fills ? 'h-full' : 'min-h-full'">
            <div ref="top" aria-hidden="true" />
            <div class="sticky top-0 z-10 flex-none">
                <slot name="header" :is-bar="fills || isScrolled" />
            </div>
            <slot />
        </article>
    </div>
</template>
