<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import PlanPhases from "../phase/PlanPhases.vue";
import type { PlanShowPage } from "@generated/types/plans";

/**
 * A plan beside its list: the record reader, with its progress split by phase and each phase with its goal and tasks
 * in the main column.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<PlanShowPage>, "reader" | "phases">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader">
        <template v-if="phases.phases.length > 0" #main>
            <div class="px-6 pb-7"><PlanPhases :phases="phases" /></div>
        </template>
    </RecordReader>
</template>
