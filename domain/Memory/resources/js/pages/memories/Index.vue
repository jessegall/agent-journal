<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { MemoryIndexPage } from "@/generated/types/memory";

defineOptions({ inheritAttrs: false });
defineProps<Required<MemoryIndexPage>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
