<script setup lang="ts">
import type { ListPageProps } from "@layouts/listPageProps";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { TasksIndexPage } from "@generated/types/tasks";

defineOptions({ inheritAttrs: false });
defineProps<ListPageProps<TasksIndexPage>>();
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
