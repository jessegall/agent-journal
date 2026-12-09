<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { done } from "@/routes/account-setup";
import { enable } from "@/routes/two-factor";
import type { AccountTwoStepPage } from "@generated/types/core";

/**
 * The offer of two-step sign-in: Not now goes on to the end, Turn it on makes its key and shows the code to scan.
 */
defineProps<AccountTwoStepPage>();
</script>

<template>
    <SetupPageLayout :header="header" :layout="layout" @primary="router.post(enable().url)">
        <template #actions>
            <Button variant="ghost" data-account-not-now @click="router.visit(done().url)">{{ notNowLabel }}</Button>
        </template>
    </SetupPageLayout>
</template>
