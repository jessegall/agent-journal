<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ProjectsIndexPage } from "@generated/types/projects";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<ProjectsIndexPage, "recordActions">>>();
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
