<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import PrintedCommand from "@components/terminal/PrintedCommand.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { useProcessLines } from "@shared/processProgress";
import type { ChatProcessData } from "@generated/types/chat";
import RecordCardValue from "../display/RecordCardValue.vue";

/**
 * The panel beside a chat that shows one process: how it is doing, its Stop and all it printed, also while it runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    process: ChatProcessData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const output = useProcessLines(runningId, () => props.process.card?.output ?? null);

// ----------[ Computed ]----------

const card = computed(() => props.process.card && { ...props.process.card, output: output.value });

// ----------[ Methods ]----------

function runningId(): string | null {
    const given = props.process.card;

    return given?.isRunning ? (given.value?.processId ?? null) : null;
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
                        <PrintedCommand :command="card.command" :output="card.output" :empty-text="card.emptyText" />
                    </TerminalScreen>
                </div>
            </template>
            <template v-else>
                <EmptyState density="panel" :title="process.reader.emptyText ?? ''" data-process-gone />
            </template>
        </template>
    </RecordReader>
</template>
