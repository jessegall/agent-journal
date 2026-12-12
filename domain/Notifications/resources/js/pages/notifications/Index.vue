<script setup lang="ts">
import type { ListPageProps } from "@layouts/listPageProps";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { NotificationsIndexPage } from "@generated/types/notifications";

defineOptions({ inheritAttrs: false });
defineProps<ListPageProps<NotificationsIndexPage>>();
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
