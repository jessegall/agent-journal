<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { ConnectProjectSetupPage } from "@generated/types/projects";

/**
 * Where the project is: one card for each way to connect it.
 */

// ----------[ Setup ]----------

defineProps<Required<ConnectProjectSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" />
</template>
