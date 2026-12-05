<script setup lang="ts">
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { ConnectPage } from "@generated/types/setups";

/**
 * The welcome setup's step that asks where the project is: one card for each way to connect it.
 */
defineProps<ConnectPage>();
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" />
</template>
