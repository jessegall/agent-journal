<script setup lang="ts">
import RunHistory from "@domain/automation/exports/RunHistory.vue";
import type { ChatAutomationData } from "@generated/types/chat";

/** The expanded history for a row in the automations card. */

// ----------[ Setup ]----------

defineProps<{
    automation: ChatAutomationData;
}>();
</script>

<template>
    <RunHistory :automation-id="automation.id" :stamp="`${automation.version}:${automation.historyVersion}`" />
</template>
