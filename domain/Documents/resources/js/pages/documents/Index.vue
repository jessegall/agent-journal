<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@shared/CoreTypes";

/**
 * Every Documents page: the documents and reports, and beside them what the page names for its slot, such as one
 * document or report at one of its tabs.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs }" data-library />
</template>
