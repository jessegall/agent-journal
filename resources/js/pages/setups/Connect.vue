<script setup lang="ts">
import SetupStepLayout from "@/layouts/SetupStepLayout.vue";
import type { ConnectPage } from "@generated/types/setups";

/**
 * The welcome setup's step that asks where the project is: one card for each way to connect it.
 */
defineProps<ConnectPage>();
</script>

<template>
    <SetupStepLayout :cursor="cursor" :layout="layout" />
</template>
