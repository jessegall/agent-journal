<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ScriptsIndexPage } from "@/generated/types/scripts";

defineOptions({ inheritAttrs: false });
defineProps<Required<ScriptsIndexPage>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
