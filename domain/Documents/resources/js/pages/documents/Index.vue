<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { DocumentsIndexPage } from "@generated/types/documents";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<DocumentsIndexPage, "recordActions">>>();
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
