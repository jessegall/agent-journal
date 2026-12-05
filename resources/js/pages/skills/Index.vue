<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@/generated/types/core";

/**
 * Every Skills page: the list of skills, and beside it what the page names for its slot, such as one skill's page.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs }" data-skills />
</template>
