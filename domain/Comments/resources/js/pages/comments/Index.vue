<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { CommentsIndexPage } from "@generated/types/comments";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<CommentsIndexPage, "recordActions">>>();
</script>

<template>
    <ListPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :page-props="{ ...$attrs }"
    />
</template>
