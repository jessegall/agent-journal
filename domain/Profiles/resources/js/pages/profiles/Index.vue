<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ProfilesIndexPage } from "@generated/types/profiles";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<ProfilesIndexPage, "recordActions">>>();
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
