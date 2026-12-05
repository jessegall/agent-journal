<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@shared/CoreTypes";

/**
 * Every Plans page: the plans, and beside them what the page names for its slot, such as one plan at one of its tabs,
 * one of its phases or one of its tasks.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs }" data-plans />
</template>
