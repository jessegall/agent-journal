<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { name } from "@/routes/account-setup";
import type { AccountWelcomePage } from "@generated/types/core";

/**
 * The first page of a journal with no account: the greeting, and Get started into making the account.
 */
defineProps<AccountWelcomePage>();
</script>

<template>
    <SetupPageLayout :header="header" :layout="layout" @primary="router.visit(name().url)" />
</template>
