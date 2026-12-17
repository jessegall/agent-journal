<script setup lang="ts">
import EasedHeight from "@components/layout/EasedHeight.vue";

/**
 * The body of a Dialog: it takes the height the frame leaves between the header and the footer, scrolls when its
 * content is taller, and eases to the height of content that changes, such as content that loaded. It has no padding:
 * the content brings its own.
 */
</script>

<template>
    <div class="min-h-0 flex-1 overflow-y-auto">
        <EasedHeight><slot /></EasedHeight>
    </div>
</template>
