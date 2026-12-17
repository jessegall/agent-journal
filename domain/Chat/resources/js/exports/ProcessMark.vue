<script setup lang="ts">
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { onBeforeUnmount, ref, watch } from "vue";
import CommandOutput from "../components/display/CommandOutput.vue";
import ChatShellSegments from "../components/list/ChatShellSegments.vue";
import { runTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { ProcessMarkData } from "@generated/types/chat";

/**
 * A command as its chat mark opens it: the command line, the last lines it printed, its segments, how long it ran,
 * counting on each second while it runs, and its exit code once known.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: ProcessMarkData;
}>();

const TICK_MS = 1000;
const TIMER = setInterval(tick, TICK_MS);

// ----------[ State ]----------

const elapsed = ref(props.content.elapsedMs);

// ----------[ Watchers ]----------

watch(() => props.content, takeElapsed);

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearInterval(TIMER));

// ----------[ Methods ]----------

function takeElapsed(content: ProcessMarkData): void {
    elapsed.value = content.elapsedMs;
}

function tick(): void {
    if (props.content.isRunning) elapsed.value += TICK_MS;
}

function exitLine(code: number): string {
    return translate("chat.frontend.exports.process_mark.exit", { code });
}
</script>

<template>
    <div class="flex flex-col" data-process-mark>
        <TerminalScreen :content="content.output">
            <div class="flex flex-col gap-1 py-2">
                <pre
                    class="px-4 wrap-anywhere whitespace-pre-wrap text-term-out"
                    data-process-command
                    v-text="content.command"
                />
                <CommandOutput dialog :text="content.output" :empty-text="content.emptyText" />
            </div>
        </TerminalScreen>
        <template v-if="content.segments.length > 0">
            <div class="px-4 py-2"><ChatShellSegments :segments="content.segments" /></div>
        </template>
        <div class="flex items-center gap-3 px-4 py-2 text-small text-text-3">
            <span class="tabular-nums" data-process-elapsed>{{ runTime(elapsed) }}</span>
            <span v-if="content.exitCode !== null" data-process-exit>{{ exitLine(content.exitCode) }}</span>
        </div>
    </div>
</template>
