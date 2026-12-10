<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { PlansIndexPage } from "@/generated/types/plans";

defineOptions({ inheritAttrs: false });
defineProps<Required<PlansIndexPage>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
