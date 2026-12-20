<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import type { RecordReaderData } from "@generated/types/core";

/**
 * The panel beside a chat that reads one record of it.
 */

// ----------[ Setup ]----------

defineProps<{
    record?: RecordReaderData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="record"><RecordReader :reader="record" /></template>
</template>
