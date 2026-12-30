<script setup lang="ts">
import LogTimeline from "./LogTimeline.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { TaskShowPage } from "@generated/types/tasks";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A task beside its list: the record reader, with the messages it comes from and its log by day in its main column.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<TaskShowPage, "reader" | "messages" | "timeline">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template #main>
            <template v-if="messages.lines.length > 0">
                <TitledSection :title="messages.title" :level="3" compact is-inset class="pb-6.5" data-task-messages>
                    <ReaderLines :lines="messages.lines" is-inset />
                </TitledSection>
            </template>
            <div class="pb-7"><LogTimeline :timeline="timeline" /></div>
        </template>
    </RecordReader>
</template>
