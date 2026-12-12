<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { NotificationsIndexPage } from "@generated/types/notifications";

defineOptions({ inheritAttrs: false });
defineProps<Required<Omit<NotificationsIndexPage, "recordActions">>>();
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
