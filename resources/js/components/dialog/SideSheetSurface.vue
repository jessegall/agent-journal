<script setup lang="ts">
import { onMounted, useTemplateRef } from "vue";

/**
 * The surface of a full-height sheet from the right, over its backdrop: named for screen readers, and given focus when
 * it opens.
 */
defineProps<{ label: string }>();

const section = useTemplateRef<HTMLElement>("section");

onMounted(() => section.value?.focus());
</script>

<template>
    <section
        ref="section"
        tabindex="-1"
        role="region"
        :aria-label="label"
        class="absolute inset-y-0 right-0 z-[calc(var(--z-scrim)+1)] flex w-[min(560px,calc(100%-16px))] flex-col overflow-hidden border-l border-border-2 bg-raised shadow-lg outline-none transition-transform duration-(--duration-pop) starting:translate-x-full motion-reduce:transition-none"
    >
        <slot />
    </section>
</template>
