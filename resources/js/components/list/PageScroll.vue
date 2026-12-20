<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import type { Component } from "vue";

/**
 * A list that the page sends one part at a time, with the settings of Inertia's own: scrolling reads the next part.
 */

// ----------[ Setup ]----------

const SCROLLING_LIST: Component = InfiniteScroll;
</script>

<template>
    <component :is="SCROLLING_LIST" preserve-url><slot /></component>
</template>
