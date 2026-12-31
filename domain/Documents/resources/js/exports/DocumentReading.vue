<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";
import type { RecordReaderData } from "@generated/types/core";

/**
 * A document as it reads in a panel: its title, its text and its outline where there is room. A page adds its own buttons
 * to the header in `actions`.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Partial<RecordParts> & {
        record?: RecordReaderData;
    }
>();

defineOptions({
    inheritAttrs: false,
});

defineSlots<{
    actions?: () => unknown;
}>();
</script>

<template>
    <template v-if="record">
        <RecordReader :reader="record" v-bind="partsOf(props as RecordParts)">
            <template #actions><slot name="actions" /></template>
        </RecordReader>
    </template>
</template>
