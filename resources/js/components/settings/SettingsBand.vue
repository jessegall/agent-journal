<script setup lang="ts">
import type { Component } from "vue";

/**
 * One strip of a settings page: its line under it runs from edge to edge, and what stands in it keeps the one left and
 * right edge of the page. Every other piece of a settings page stands on it.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        as?: string | Component;
    }>(),
    {
        as: "div",
    },
);
</script>

<template>
    <component :is="as" class="border-b border-line px-settings" data-settings-band><slot /></component>
</template>
