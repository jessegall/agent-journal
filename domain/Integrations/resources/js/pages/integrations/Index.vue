<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { IntegrationsIndexPage } from "@generated/types/integrations";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<IntegrationsIndexPage, "recordActions">>>();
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
