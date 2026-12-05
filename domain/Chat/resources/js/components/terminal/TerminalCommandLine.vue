<script setup lang="ts">
import ItemAction from "@components/button/ItemAction.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import EarlierLinesButton from "./EarlierLinesButton.vue";
import { useTerminalOutput } from "../../composables/useTerminalOutput";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { load, LoaderCancelled, chatTerminalOutput } from "@shared/loaders";
import type { TerminalCommandData, TerminalOutputData } from "@generated/types/chat";
import { computed, ref } from "vue";

/**
 * One command of an agent's terminal: a $ and its line, cut to one line until opened; opening it reads the last lines
 * the command printed once and shows them under the line, with the line whole and earlier lines a press away.
 */
const props = defineProps<{ command: TerminalCommandData }>();

const isOpen = ref(false);
const printed = ref<TerminalOutputData | "reading" | "unreadable">("reading");
const outputId = computed(() => `terminal-output-${props.command.runId}`);
const output = computed(() => (typeof printed.value === "string" ? null : printed.value));
const printedOutput = useTerminalOutput(() => ({
    blocks: output.value?.blocks ?? [],
    earlier: output.value?.earlier ?? null,
    later: output.value?.later ?? null,
}));
const outputState = computed(() => {
    if (typeof printed.value === "string") return printed.value;

    return printedOutput.lines.value.length === 0 ? "empty" : "printed";
});
const ending = computed(() => {
    if (props.command.isRunning && props.command.startedAt === null) return "starting";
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
        <ItemAction
            appearance="log"
            class="flex w-full items-baseline gap-2 px-3 py-0.5 text-left text-term-text hover:bg-term-dim/15 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :expanded="isOpen"
            :aria-controls="outputId"
            @click="toggle"
        >
            <span class="flex-none text-term-dim">$</span>
            <span class="min-w-0 flex-1" :class="isOpen ? 'break-all whitespace-pre-wrap' : 'truncate'">{{
                command.line
            }}</span>
            <template v-if="ending !== ''">
                <span class="flex-none" :class="command.isRunning ? 'text-term-dim' : 'text-term-error'">
                    {{ ending }}
                </span>
            </template>
        </ItemAction>
        <template v-if="isOpen">
            <div :id="outputId" class="px-3 pb-1.5 pl-6.5 text-term-out" data-terminal-output>
                <SwitchCase :value="outputState">
                    <template #reading>
                        <InlineLoading>Reading the output</InlineLoading>
                    </template>
                    <template #unreadable>
                        <p class="text-term-dim">The output could not be read.</p>
                    </template>
                    <template #empty>
                        <p class="text-term-dim">It printed nothing.</p>
                    </template>
                    <template #printed>
                        <template v-if="output !== null">
                            <template v-if="printedOutput.hasEarlier.value">
                                <EarlierLinesButton
                                    :is-reading="printedOutput.isReadingEarlier.value"
                                    :has-failed="printedOutput.hasFailed.value"
                                    @read="printedOutput.readEarlier()"
                                />
                            </template>
                            <pre class="font-mono whitespace-pre-wrap">{{ printedOutput.lines.value.join("\n") }}</pre>
                        </template>
                    </template>
                </SwitchCase>
            </div>
        </template>
    </li>
</template>
