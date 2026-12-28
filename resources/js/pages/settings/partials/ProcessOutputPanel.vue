<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ProcessFacts from "@components/feedback/ProcessFacts.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { useProcessLines } from "@shared/processProgress";
import { useShownPaths } from "@shared/shownPath";
import type { ProcessOutputData } from "@/generated/types/core";

/**
 * The output of one process in the panel beside the list of processes: its name, how far it is, Stop, and its command
 * with the last lines it printed, also while it runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    processOutput: ProcessOutputData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const output = useProcessLines(runningId, () => props.processOutput.output);

// ----------[ Computed ]----------

const process = computed(() => props.processOutput.process);

// ----------[ Methods ]----------

function runningId(): string | null {
    const { id, state } = props.processOutput.process;

    return state.runningSince === null ? null : id;
}
</script>

<template>
    <section class="absolute inset-0 flex min-h-0 flex-col bg-bg-2" data-process-output>
        <header class="flex flex-none items-center gap-3 border-b border-line px-4 py-2.5">
            <div class="min-w-0 flex-1">
                <h3 class="truncate text-body font-medium">{{ shown(process.name) }}</h3>
                <p class="truncate text-small text-text-3"><ProcessFacts :process="process" /></p>
            </div>
            <template v-if="process.stop"><PageActionButton :action="process.stop" data-process-stop /></template>
        </header>
        <TerminalScreen class="flex-1" :content="output">
            <div class="px-3.5 py-2 wrap-anywhere whitespace-pre-wrap">
                <p class="text-term-dim" data-command-line>$ {{ shown(processOutput.command) }}</p>
                <pre
                    class="font-[inherit] whitespace-pre-wrap"
                    :class="output ? 'text-term-out' : 'text-term-dim'"
                    data-command-output
                    v-text="shown(output || processOutput.emptyText)"
                />
            </div>
        </TerminalScreen>
    </section>
</template>
