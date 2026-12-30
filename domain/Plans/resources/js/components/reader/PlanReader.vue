<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import PlanPhases from "../phase/PlanPhases.vue";
import type { PlanShowPage } from "@generated/types/plans";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A plan beside its list: the record reader, with its progress split by phase and each phase with its goal and tasks
 * in the main column.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<PlanShowPage, "reader" | "phases">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template v-if="phases.phases.length > 0" #main>
            <div class="pb-7"><PlanPhases :phases="phases" /></div>
        </template>
    </RecordReader>
</template>
