<script setup lang="ts">
import type { ListPageProps } from "@layouts/listPageProps";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { QuestionsIndexPage } from "@generated/types/questions";

defineOptions({ inheritAttrs: false });
defineProps<ListPageProps<QuestionsIndexPage>>();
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
