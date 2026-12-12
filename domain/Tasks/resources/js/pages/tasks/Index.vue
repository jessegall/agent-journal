<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { TasksIndexPage } from "@generated/types/tasks";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<TasksIndexPage, "recordActions">>>();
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
