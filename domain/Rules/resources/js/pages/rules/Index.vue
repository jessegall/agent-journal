<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { RulesIndexPage } from "@generated/types/rules";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<RulesIndexPage, "recordActions">>>();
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
