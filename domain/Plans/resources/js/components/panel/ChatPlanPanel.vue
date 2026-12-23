<script setup lang="ts">
import PlanReader from "../reader/PlanReader.vue";
import type { ChatPlanPage } from "@generated/types/plans";

/**
 * The panel beside a chat that reads one plan of it, with its phases.
 */

// ----------[ Setup ]----------

defineProps<Pick<ChatPlanPage, "record" | "phases">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <PlanReader :reader="record" :phases="phases" />
</template>
