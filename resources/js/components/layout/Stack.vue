<script setup lang="ts">
/**
 * Children one after another with an even gap: in a column by default, or side by side and centred in a row.
 */
defineProps<{
    as?: "div" | "section" | "form" | "article" | "ol" | "ul" | "li";
    gap?: "none" | "tight" | "normal" | "wide";
    row?: boolean;
}>();
</script>

<template>
    <component
        :is="as ?? 'div'"
        class="flex"
        :class="[row ? 'flex-row items-center' : 'flex-col', { none: '', tight: 'gap-1', normal: 'gap-2', wide: 'gap-3' }[gap ?? 'normal']]"
    >
        <slot />
    </component>
</template>
