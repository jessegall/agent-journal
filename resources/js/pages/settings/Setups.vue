<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { SetupsIndexPage } from "@generated/types/core";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<SetupsIndexPage, "recordActions">>>();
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
