<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";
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
            <OutcomeMark tone="good" large><Icon name="tick" :size="22" /></OutcomeMark>
        </template>
    </SetupPageLayout>
</template>
