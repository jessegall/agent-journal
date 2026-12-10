<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";

defineOptions({ inheritAttrs: false });
defineProps<{
    results: InstanceType<typeof ListPageLayout>["$props"]["results"];
    frame: InstanceType<typeof ListPageLayout>["$props"]["frame"];
    filters: InstanceType<typeof ListPageLayout>["$props"]["filters"];
    selectedKey: string | null;
}>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
