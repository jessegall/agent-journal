<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import ProposalDecision from "../ProposalDecision.vue";
import type { IntegrationProposalPage } from "@generated/types/integrations";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A proposed integration beside the integrations: the record reader, with what is proposed and its buttons in the main
 * column.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<IntegrationProposalPage, "reader" | "decision">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template #main>
            <div class="px-6 pt-5 pb-7">
                <ProposalDecision :decision="decision" />
            </div>
        </template>
    </RecordReader>
</template>
