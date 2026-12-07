<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@shared/CoreTypes";

/**
 * Every script page: the saved templates or the built-in examples, and beside them what the page names for its slot.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs }" />
</template>
