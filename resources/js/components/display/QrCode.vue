<script setup lang="ts">
/**
 * A QR code the server drew as an SVG, in a 132 px white box with a border, so a phone reads it in light and dark.
 * The label names it for a screen reader.
 */
defineProps<{ svg: string; label: string }>();
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -- the SVG is the server's own drawing of the code, never user text -->
    <span
        role="img"
        :aria-label="label"
        class="block size-[132px] shrink-0 rounded-field border border-border-2 bg-white p-2 text-[#1c1a18] [&>svg]:size-full"
        data-qr-code
        v-html="svg"
    />
</template>
