<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";
import type { ChatProcessData } from "@generated/types/chat";
import PrintedCommand from "../display/PrintedCommand.vue";
import RecordCardValue from "../display/RecordCardValue.vue";

/**
 * The panel beside a chat that shows one process: how it is doing, its Stop and all it printed, read again while it runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    process: ChatProcessData;
}>();

defineOptions({
    inheritAttrs: false,
});

const READ_AGAIN_MILLISECONDS = 3000;

// ----------[ Composables ]----------

const { start, stop } = usePoll(
    READ_AGAIN_MILLISECONDS,
    { only: ["process"], headers: { [CAUSE_HEADER]: AUTOMATIC } },
    { autoStart: false, mode: "rest" },
);

// ----------[ Computed ]----------

const card = computed(() => props.process.card);
const isRunning = computed(() => card.value?.isRunning === true);

// ----------[ Watchers ]----------

watch(isRunning, readWhileRunning, { immediate: true });

// ----------[ Methods ]----------

function readWhileRunning(): void {
    if (isRunning.value) start();
    else stop();
}
</script>

<template>
    <RecordReader :reader="process.reader">
        <template #actions>
            <template v-if="card?.action"><PageActionButton :action="card.action" data-process-stop /></template>
        </template>
        <template #main>
            <template v-if="card">
                <template v-if="card.value">
                    <p class="mt-1 px-6"><RecordCardValue :value="card.value" is-whole /></p>
                </template>
                <div class="relative mt-4 min-h-80 flex-1" data-process-output>
                    <TerminalScreen class="absolute inset-0" :content="card.output">
                        <PrintedCommand :card="card" />
                    </TerminalScreen>
                </div>
            </template>
            <template v-else>
                <EmptyState density="panel" :title="process.reader.emptyText ?? ''" data-process-gone />
            </template>
        </template>
    </RecordReader>
</template>
