<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ProcessState from "@components/feedback/ProcessState.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";
import { useShownPaths } from "@shared/shownPath";
import type { ProcessOutputData } from "@/generated/types/core";

/**
 * The output of one process in the panel beside the list of processes: its name, how far it is, Stop, and its command
 * with the last lines it printed, read again while it runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    processOutput: ProcessOutputData;
}>();

defineOptions({
    inheritAttrs: false,
});

const READ_AGAIN_MILLISECONDS = 3000;

// ----------[ Composables ]----------

const { shown } = useShownPaths();

const { start, stop } = usePoll(
    READ_AGAIN_MILLISECONDS,
    { only: ["processOutput"], headers: { [CAUSE_HEADER]: AUTOMATIC } },
    { autoStart: false, mode: "rest" },
);

// ----------[ Computed ]----------

const process = computed(() => props.processOutput.process);
const isRunning = computed(() => process.value.state.runningSince !== null);

// ----------[ Watchers ]----------

watch(isRunning, readWhileRunning, { immediate: true });

// ----------[ Methods ]----------

function readWhileRunning(): void {
    if (isRunning.value) start();
    else stop();
}
</script>

<template>
    <section class="absolute inset-0 flex min-h-0 flex-col bg-bg-2" data-process-output>
        <header class="flex flex-none items-center gap-3 border-b border-line px-4 py-2.5">
            <div class="min-w-0 flex-1">
                <h3 class="truncate text-body font-medium">{{ shown(process.name) }}</h3>
                <p class="truncate text-small text-text-3">
                    <ProcessState :state="process.state" />
                    <span class="ml-2">{{ process.facts }}</span>
                </p>
            </div>
            <template v-if="process.stop"><PageActionButton :action="process.stop" data-process-stop /></template>
        </header>
        <TerminalScreen class="flex-1" :content="processOutput.output">
            <div class="px-3.5 py-2 wrap-anywhere whitespace-pre-wrap">
                <p class="text-term-dim" data-command-line>$ {{ shown(processOutput.command) }}</p>
                <pre
                    class="font-[inherit] whitespace-pre-wrap"
                    :class="processOutput.output ? 'text-term-out' : 'text-term-dim'"
                    data-command-output
                    v-text="shown(processOutput.output || processOutput.emptyText)"
                />
            </div>
        </TerminalScreen>
    </section>
</template>
