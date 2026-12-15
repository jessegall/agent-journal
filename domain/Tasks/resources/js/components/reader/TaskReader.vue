<script setup lang="ts">
import LogTimeline from "@components/reader/LogTimeline.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { TaskShowPage } from "@generated/types/tasks";

/**
 * A task beside its list: the record reader, with the task's log by day in its main column.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<TaskShowPage>, "reader" | "timeline">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader">
        <template #main>
            <div class="px-6 pb-7"><LogTimeline :timeline="timeline" /></div>
        </template>
    </RecordReader>
</template>
