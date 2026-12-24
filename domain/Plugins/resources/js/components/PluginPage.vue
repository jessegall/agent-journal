<script setup lang="ts">
import ScrollPane from "@components/layout/ScrollPane.vue";

/**
 * The frame of a page of the plugins: its bar, and what stands under it, which scrolls.
 */
</script>

<template>
    <div class="relative flex h-full min-h-0 flex-col" data-plugin-page>
        <slot name="bar" />
        <ScrollPane class="@container"><slot /></ScrollPane>
    </div>
</template>
