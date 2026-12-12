<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ScriptsIndexPage } from "@generated/types/scripts";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<ScriptsIndexPage, "recordActions">>>();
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
