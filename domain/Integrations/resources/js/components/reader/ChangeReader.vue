<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import ChangeDecision from "../ChangeDecision.vue";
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
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template #main>
            <div class="px-6 pt-5 pb-7">
                <ChangeDecision :decision="decision" />
            </div>
        </template>
    </RecordReader>
</template>
