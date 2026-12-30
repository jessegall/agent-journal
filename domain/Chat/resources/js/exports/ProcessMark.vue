<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { onBeforeUnmount, ref, watch } from "vue";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";
import { runTime } from "@shared/format";
import { useProcessEnd, useProcessLines } from "@shared/processProgress";
import { useShownPaths } from "@shared/shownPath";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ProcessMarkData } from "@generated/types/chat";

/**
 * A command as its chat mark opens it: the command line, the last lines it printed, how long it ran, counting on
 * each second while it runs, and its exit code once known. The dialog is read once more when the command ended.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: ProcessMarkData;
}>();

const TICK_MS = 1000;
const TIMER = setInterval(tick, TICK_MS);

// ----------[ State ]----------

const elapsed = ref(props.content.elapsedMs);

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const dialog = useDialog();
const output = useProcessLines(runningId, () => props.content.output);

// ----------[ Watchers ]----------

watch(() => props.content, takeElapsed);

// ----------[ Lifecycle ]----------

useProcessEnd(runningId, () => dialog.reload({ headers: { [CAUSE_HEADER]: AUTOMATIC } }));
onBeforeUnmount(() => clearInterval(TIMER));

// ----------[ Methods ]----------

function takeElapsed(content: ProcessMarkData): void {
    elapsed.value = content.elapsedMs;
}

function tick(): void {
    if (props.content.isRunning && !props.content.isWaiting) elapsed.value += TICK_MS;
}

function runningId(): string | null {
    return props.content.isRunning ? props.content.processId : null;
}

function exitLine(code: number): string {
    return translate("chat.frontend.exports.process_mark.exit", { code });
}
</script>

<template>
    <div class="flex h-full flex-col" data-process-mark>
        <TerminalScreen class="flex-1" :content="output">
            <div class="flex flex-col gap-1 py-2">
                <pre
                    class="px-4 wrap-anywhere whitespace-pre-wrap text-term-out"
                    data-process-command
                    v-text="shown(content.command)"
                />
                <pre
                    class="px-4 wrap-anywhere whitespace-pre-wrap"
                    :class="output ? 'text-term-out' : 'text-term-dim'"
                    data-command-output
                    v-text="shown(output || content.emptyText)"
                />
            </div>
        </TerminalScreen>
        <div class="flex flex-none items-center gap-3 px-4 py-2 text-small text-text-3">
            <span class="inline-flex" role="img" :aria-label="content.type" :title="content.type" data-process-icon>
                <Icon :name="content.icon" :size="14" />
            </span>
            <span class="tabular-nums" data-process-elapsed>{{ runTime(elapsed) }}</span>
            <template v-if="content.exitCode !== null">
                <span data-process-exit>{{ exitLine(content.exitCode) }}</span>
            </template>
        </div>
    </div>
</template>
