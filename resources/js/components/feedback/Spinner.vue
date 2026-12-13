<script setup lang="ts">
/**
 * A turning ring in the current text colour, for work that is under way: 11 px beside a line of text, 14 px
 * in the place of an icon (md) and 28 px alone in the middle of a step (lg). It turns once per 0.9 s, and per 3 s under reduced motion. It is hidden
 * from assistive technology; the Status word carries the meaning.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        size?: "sm" | "md" | "lg";
    }>(),
    {
        size: "sm",
    },
);
</script>

<template>
    <span
        aria-hidden="true"
        class="spinner inline-block shrink-0 rounded-full border-current/30 border-t-current"
        :class="{ sm: 'size-2.75 border-[1.5px]', md: 'size-3.5 border-2', lg: 'size-7 border-[2.5px]' }[size]"
    />
</template>
