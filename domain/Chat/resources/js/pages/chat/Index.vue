<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ChatsIndexPage } from "@generated/types/chat";

/**
 * Every chat the viewer is in, the newest first; each opens its chat page.
 */
defineProps<Required<Omit<ChatsIndexPage, "recordActions">>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" />
</template>
