<script setup lang="ts">
import ScrollPane from "@components/layout/ScrollPane.vue";

/**
 * A record's page across the whole width: its header on top, then its content, which scrolls under it, or scrolls
 * itself when it `fills` the height.
 */

// ----------[ Setup ]----------

defineProps<{
    fills?: boolean;
}>();
</script>

<template>
    <article data-reader class="@container flex h-full flex-col">
        <slot name="header" />
        <ScrollPane :fills="fills"><slot /></ScrollPane>
    </article>
</template>
