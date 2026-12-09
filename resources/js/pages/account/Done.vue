<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import FinishedMark from "@components/feedback/FinishedMark.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { home } from "@/routes";
import type { AccountDonePage } from "@generated/types/core";

/**
 * The end of the account's steps: the good mark, the greeting by first name, and Connect a project into the journal's
 * setup.
 */
defineProps<AccountDonePage>();
</script>

<template>
    <SetupPageLayout :header="header" :layout="layout" @primary="router.visit(home().url)">
        <template #mark>
            <FinishedMark />
        </template>
    </SetupPageLayout>
</template>
