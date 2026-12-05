<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@shared/CoreTypes";

/**
 * Every Rules page: the rules, and beside them what the page names for its slot, such as one rule's page.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs, layout }" data-rules />
</template>
