<script setup lang="ts">
import ItemAction from "@domain/chat/components/button/ItemAction.vue";
import TerminalOutput from "./TerminalOutput.vue";
import type { TerminalCommandData } from "@generated/types/chat";
import { computed, ref, watch } from "vue";

/**
 * One command of an agent's terminal: a $ and its line, cut to one line until opened; opening it reads the last lines
 * the command printed once and shows them under the line, with the line whole and earlier lines a press away.
 */
const props = defineProps<{ command: TerminalCommandData }>();

const isOpen = ref(false);
const outputId = computed(() => `terminal-output-${props.command.runId}`);
const selector = computed(() => ({ runId: props.command.runId, piece: null, stream: null, segmentId: null }));
watch(() => props.command.runId, () => (isOpen.value = false));
const ending = computed(() => {
    if (props.command.isRunning && props.command.startedAt === null) return "starting";
    if (props.command.isRunning) return "running";
    if (props.command.exitCode === null || props.command.exitCode === 0) return "";

    return `exit ${props.command.exitCode}`;
});
</script>

<template>
    <li data-terminal-command>
        <ItemAction
            appearance="log"
            class="flex w-full items-baseline gap-2 px-3 py-0.5 text-left text-term-text hover:bg-term-dim/15 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :expanded="isOpen"
            :aria-controls="outputId"
            @click="isOpen = !isOpen"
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
                <TerminalOutput :selector="selector" :placement="outputId" :dock="false" :running="command.isRunning" #default="{ lines }">
                    <p v-if="lines.length === 0" class="text-term-dim">It printed nothing.</p>
                    <pre v-else class="font-mono whitespace-pre-wrap" data-terminal-items><span v-for="line in lines" :key="line.key" class="block min-h-[1em]" :data-byte-line="line.key" :data-partial="line.partial">{{ line.text }}</span></pre>
                </TerminalOutput>
            </div>
        </template>
    </li>
</template>
