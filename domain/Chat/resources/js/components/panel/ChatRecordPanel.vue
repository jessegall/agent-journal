<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";
import type { RecordReaderData } from "@generated/types/core";

/**
 * The panel beside a chat that reads one record of it.
 */

// ----------[ Setup ]----------

const props = defineProps<
    RecordParts & {
        record?: RecordReaderData;
    }
>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="record"><RecordReader :reader="record" v-bind="partsOf(props)" /></template>
</template>
