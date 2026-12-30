<script setup lang="ts">
import ProposalDecision from "../ProposalDecision.vue";
import DecidingReader from "./DecidingReader.vue";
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
    <DecidingReader :reader="reader" v-bind="partsOf(props)">
        <ProposalDecision :decision="decision" />
    </DecidingReader>
</template>
