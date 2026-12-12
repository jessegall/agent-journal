<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { SkillsIndexPage } from "@generated/types/skills";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<SkillsIndexPage, "recordActions">>>();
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
