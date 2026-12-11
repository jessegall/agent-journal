<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { AccountsIndexPage } from "@generated/types/agents";

defineOptions({ inheritAttrs: false });
defineProps<Required<AccountsIndexPage>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
