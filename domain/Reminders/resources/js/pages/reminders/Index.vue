<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { RemindersIndexPage } from "@/generated/types/reminders";

defineOptions({ inheritAttrs: false });
defineProps<Required<RemindersIndexPage>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
