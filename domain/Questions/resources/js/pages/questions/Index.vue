<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { QuestionsIndexPage } from "@generated/types/questions";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<QuestionsIndexPage, "recordActions">>>();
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
