<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { FilesIndexPage } from "@generated/types/chat";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<FilesIndexPage, "recordActions">>>();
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
