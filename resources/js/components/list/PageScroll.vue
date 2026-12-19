<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import type { Component } from "vue";
import { isBehindDialog } from "@shared/dialogPage";

/**
 * A list that the page sends one part at a time, with the settings of Inertia's own: scrolling reads the next part.
 * Behind a dialog page it shows the parts that were read, as the open page then sends no list to read on.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const SCROLLING_LIST: Component = InfiniteScroll;
const IS_BEHIND_DIALOG = isBehindDialog();
</script>

<template>
    <template v-if="IS_BEHIND_DIALOG">
        <div :class="$attrs.class"><slot /></div>
    </template>
    <template v-else>
        <component :is="SCROLLING_LIST" v-bind="$attrs" preserve-url><slot /></component>
    </template>
</template>
