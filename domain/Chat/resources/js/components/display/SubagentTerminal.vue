<script setup lang="ts">
import { reactive } from "vue";
import type { ChatTerminalLineData } from "@generated/types/chat";
import ChatTerminalLine from "./ChatTerminalLine.vue";

/**
 * Every command a subagent ran with what it printed, the newest at the bottom; choosing a command folds it to one line.
 *
 * @look bg-term
 */

// ----------[ Setup ]----------

defineProps<{
    lines: ChatTerminalLineData[];
}>();

// ----------[ State ]----------

const foldedKeys = reactive(new Set<string>());

// ----------[ Methods ]----------

function turn(line: ChatTerminalLineData): void {
    if (!foldedKeys.delete(line.key)) foldedKeys.add(line.key);
}
</script>

<template>
    <ol
        class="flex flex-1 flex-col gap-2 bg-term px-3 pt-3 pb-5 font-mono text-[12px] leading-[1.65] text-term-text"
        data-subagent-terminal
    >
        <template v-for="line in lines" :key="line.key">
            <ChatTerminalLine :line="line" :is-open="!foldedKeys.has(line.key)" @turn="turn(line)" />
        </template>
    </ol>
</template>
