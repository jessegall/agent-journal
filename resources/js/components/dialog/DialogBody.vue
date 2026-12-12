<script setup lang="ts">
/**
 * The body of a Dialog: it takes the height the frame leaves between the header and the footer and scrolls when its
 * content is taller. It has no padding: the content brings its own.
 */
</script>

<template>
    <div class="min-h-0 flex-1 overflow-y-auto">
        <slot />
    </div>
</template>
