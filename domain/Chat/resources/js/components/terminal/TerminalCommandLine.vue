<script setup lang="ts">
import RowAction from "@components/button/RowAction.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import { load, LoaderCancelled, chatTerminalOutput } from "@shared/loaders";
import type { TerminalCommandData, TerminalOutputData } from "@generated/types/chat";
import { computed, ref } from "vue";

/**
 * One command of an agent's terminal: a $ and its line, cut to one line until opened; opening it reads what the
 * command printed once and shows it under the line, with the line whole.
 */
const props = defineProps<{ command: TerminalCommandData }>();

const isOpen = ref(false);
const printed = ref<TerminalOutputData | "reading" | "unreadable">("reading");
const outputId = computed(() => `terminal-output-${props.command.runId}`);
const ending = computed(() => {
    if (props.command.isRunning) return "running";
    if (props.command.exitCode === null || props.command.exitCode === 0) return "";

    return `exit ${props.command.exitCode}`;
});

function toggle(): void {
    isOpen.value = !isOpen.value;

    if (!isOpen.value || printed.value !== "reading") return;

    load(chatTerminalOutput, { runId: props.command.runId }).then(
        (answer) => (printed.value = answer.status === "ok" ? answer.value : "unreadable"),
        (error: Error) => {
            if (!(error instanceof LoaderCancelled)) printed.value = "unreadable";
        },
    );
}
</script>

<template>
    <li data-terminal-command>
        <RowAction
            appearance="log"
            class="flex w-full items-baseline gap-2 px-3 py-0.5 text-left hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :expanded="isOpen"
            :aria-controls="outputId"
            @click="toggle"
        >
            <span class="flex-none text-text-3">$</span>
            <span class="min-w-0 flex-1" :class="isOpen ? 'break-all whitespace-pre-wrap' : 'truncate'">{{ command.line }}</span>
            <span v-if="ending !== ''" class="flex-none" :class="command.isRunning ? 'text-text-3' : 'text-danger'">
                {{ ending }}
            </span>
        </RowAction>
        <template v-if="isOpen">
            <div :id="outputId" class="px-3 pb-1.5 pl-6.5 text-text-2" data-terminal-output>
                <template v-if="printed === 'reading'">
                    <InlineLoading>Reading the output</InlineLoading>
                </template>
                <template v-else-if="printed === 'unreadable'">
                    <p class="text-text-3">The output could not be read.</p>
                </template>
                <template v-else-if="printed.lines.length === 0">
                    <p class="text-text-3">It printed nothing.</p>
                </template>
                <template v-else>
                    <p v-if="printed.isTruncated" class="text-text-3">…</p>
                    <pre class="font-mono whitespace-pre-wrap">{{ printed.lines.join("\n") }}</pre>
                </template>
            </div>
        </template>
    </li>
</template>
