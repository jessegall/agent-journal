<script setup lang="ts">
import ListPageLayout from "@library/ListPageLayout";
import type { AccountsPage } from "@library/CoreTypes";
import AddAccountPart from "./AddAccountPart.vue";
import AccountReader from "./partials/AccountReader.vue";

/**
 * The owner's accounts as their page object lays them out; Add account opens the sign-in beside the list, and choosing
 * an account reads it there.
 */
defineProps<AccountsPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(addForm || reader)" data-accounts>
        <template v-if="addForm" #reader><AddAccountPart v-bind="addForm" /></template>
        <template v-else-if="reader" #reader><AccountReader :reader="reader" /></template>
    </ListPageLayout>
</template>
