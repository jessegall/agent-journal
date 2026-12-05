<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListPageLayoutData } from "@/generated/types/core";

/**
 * Every Accounts page: the owner's accounts, and beside them what the page names for its slot: the add-account
 * sign-in or one account.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout
        :layout="layout"
        :is-reader-shown="layout.slotComponent !== undefined"
        :page-props="{ ...$attrs }"
        data-accounts
    />
</template>
