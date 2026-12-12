<script setup lang="ts">
import type { ListPageProps } from "@layouts/listPageProps";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { InboxesIndexPage } from "@generated/types/inboxes";

defineOptions({ inheritAttrs: false });
defineProps<ListPageProps<InboxesIndexPage>>();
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
