<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListFiltersData, ListFrameData, ListResultsData } from "@/generated/types/core";

/**
 * Every Accounts page: the owner's accounts, and beside them what the page names for its slot: the add-account
 * sign-in or one account.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ results: ListResultsData; frame: ListFrameData; filters: ListFiltersData; selectedKey: string | null }>();
</script>

<template>
    <ListPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :is-reader-shown="frame.slotComponent !== undefined"
        :page-props="{ ...$attrs }"
        data-accounts
    />
</template>
