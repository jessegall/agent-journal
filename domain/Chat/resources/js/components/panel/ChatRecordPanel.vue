<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * The panel beside a chat that reads one record docked in it.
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
    <RecordReader v-if="record" :reader="record" />
</template>
