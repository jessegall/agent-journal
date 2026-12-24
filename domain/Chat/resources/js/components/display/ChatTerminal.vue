<script setup lang="ts">
import { reactive, watch } from "vue";
import ChatTerminalLine from "./ChatTerminalLine.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import type { ChatTerminalLineData } from "@generated/types/chat";
import { useTerminalOutputs } from "../../composables/useTerminalOutputs";

/**
 * The commands an agent ran, one line each and the newest at the bottom, above a prompt that waits; choosing a line opens
 * it with what it printed, read once it shows, or folds it again when all start open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    lines: ChatTerminalLineData[];
    startsOpen?: boolean;
}>();

// ----------[ State ]----------

const turnedKeys = reactive(new Set<string>());

// ----------[ Composables ]----------

const { outputs, failedKeys, readOutput } = useTerminalOutputs();

// ----------[ Watchers ]----------

watch(
    () => props.startsOpen,
    () => turnedKeys.clear(),
);

// ----------[ Methods ]----------

function isOpen(line: ChatTerminalLineData): boolean {
    return Boolean(props.startsOpen) !== turnedKeys.has(line.key);
}

function turn(line: ChatTerminalLineData): void {
    if (!turnedKeys.delete(line.key)) turnedKeys.add(line.key);
}
</script>

<template>
    <TerminalScreen :content="lines.length" has-prompt>
        <ol class="pt-2" data-chat-terminal-lines>
            <template v-for="line in lines" :key="line.key">
                <ChatTerminalLine
                    :line="line"
                    :is-open="isOpen(line)"
                    :read-output="outputs.get(line.key)"
                    :has-failed="failedKeys.has(line.key)"
                    @turn="turn(line)"
                    @read="readOutput(line.key)"
                />
            </template>
        </ol>
    </TerminalScreen>
</template>
