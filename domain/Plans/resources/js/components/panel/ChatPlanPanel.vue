<script setup lang="ts">
import PlanReader from "../reader/PlanReader.vue";
import type { ChatPlanPage } from "@generated/types/plans";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * The panel beside a chat that reads one plan of it, with its phases.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<ChatPlanPage, "record" | "phases">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <PlanReader :reader="record" v-bind="partsOf(props)" :phases="phases" />
</template>
