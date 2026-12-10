<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ProfilesIndexPage } from "@/generated/types/profiles";

defineOptions({ inheritAttrs: false });
defineProps<Required<ProfilesIndexPage>>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" :page-props="{ ...$attrs }" />
</template>
