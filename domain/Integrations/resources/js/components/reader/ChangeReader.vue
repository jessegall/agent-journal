<script setup lang="ts">
import ChangeDecision from "../ChangeDecision.vue";
import DecidingReader from "./DecidingReader.vue";
import type { IntegrationChangePage } from "@generated/types/integrations";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A prepared change beside the integrations: the record reader, with what is sent and its buttons in the main column.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<IntegrationChangePage, "reader" | "decision">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <DecidingReader :reader="reader" v-bind="partsOf(props)">
        <ChangeDecision :decision="decision" />
    </DecidingReader>
</template>
