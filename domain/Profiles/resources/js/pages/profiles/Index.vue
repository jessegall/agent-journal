<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@/generated/types/core";

/**
 * Every Profiles page: the profiles, each a kind of subagent, and beside them what the page names for its slot, such
 * as one profile's page.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs }" data-profiles />
</template>
