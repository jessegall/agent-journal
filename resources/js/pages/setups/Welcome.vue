<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { WelcomeSetupPage } from "@generated/types/core";

/**
 * The greeting of a journal without an account: Get started opens the name step.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<WelcomeSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="router.visit(props.nextHref)" />
</template>
