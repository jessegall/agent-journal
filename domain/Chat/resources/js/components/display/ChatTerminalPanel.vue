<script setup lang="ts">
import { computed, reactive, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useStoredChoice } from "@shared/useStoredChoice";
import ChatPanelViewMenu from "../menu/ChatPanelViewMenu.vue";
import type { ChatLayoutData, ChatPanelData, ChatTerminalLineData } from "@generated/types/chat";

/**
 * The terminal beside a chat: every command its agents ran, one line each and the newest at the bottom, above a prompt
 * that waits. It is dark in both colour schemes; choosing a line opens the whole command with what it printed.
 */
const props = defineProps<{ panel: ChatPanelData; layout: ChatLayoutData; items?: ChatTerminalLineData[] }>();

const screen = useTemplateRef<HTMLElement>("screen");
useFollowBottom(screen, () => props.items?.length);

const detail = useStoredChoice(`chat-panel-detail:${props.panel.key}`, ["lines", "open"] as const);
const options = computed(() => [
    {
        label: "Show",
        choices: [
            { key: "lines", label: "One line each" },
            { key: "open", label: "With output" },
        ],
        chosen: detail.value,
    },
]);

// The lines the viewer turned around from what the menu chose for all of them.
const turnedKeys = reactive(new Set<string>());

function isOpen(line: ChatTerminalLineData): boolean {
    return (detail.value === "open") !== turnedKeys.has(line.key);
}

function turn(line: ChatTerminalLineData): void {
    if (!turnedKeys.delete(line.key)) turnedKeys.add(line.key);
}

function choose(_index: number, choice: string): void {
    detail.value = choice === "open" ? "open" : "lines";
    turnedKeys.clear();
}
</script>

<template>
    <ChatPanelViewMenu :options="options" @choose="choose" />
    <div
        ref="screen"
        class="absolute inset-0 overflow-y-auto bg-term py-2 font-mono text-[12px] leading-[1.65] text-term-text"
        data-chat-terminal
    >
        <ol>
            <template v-for="line in items" :key="line.key">
                <li :class="line.refusal === null ? '' : 'text-term-error'" :data-chat-terminal-line="line.prompt">
                    <Button
                        variant="bare"
                        class="flex w-full min-w-0 items-baseline gap-2 px-3 text-left font-[inherit] hover:bg-white/5"
                        :aria-expanded="isOpen(line)"
                        @click="turn(line)"
                    >
                        <span class="shrink-0 text-term-dim select-none">{{ line.prompt }}</span>
                        <span
                            class="min-w-0 flex-1"
                            :class="isOpen(line) ? 'break-words whitespace-pre-wrap' : 'truncate'"
                            data-chat-terminal-text
                            >{{ line.text }}</span
                        >
                        <template v-if="line.refusal !== null">
                            <span class="shrink-0" data-chat-terminal-refused>refused</span>
                        </template>
                    </Button>
                    <template v-if="isOpen(line) && (line.refusal ?? line.output) !== null">
                        <pre
                            class="px-3 pb-1 pl-7 break-words whitespace-pre-wrap text-term-out"
                            data-chat-terminal-output
                            >{{ line.refusal ?? line.output }}</pre
                        >
                    </template>
                </li>
            </template>
        </ol>
        <p class="flex items-center gap-2 px-3" data-chat-terminal-prompt>
            <span class="text-term-dim select-none">$</span>
            <span class="terminal-cursor h-[1.1em] w-[0.55em] bg-term-text" aria-hidden="true" />
        </p>
    </div>
</template>

<style scoped>
.terminal-cursor {
    animation: terminal-cursor 1.1s steps(1) infinite;
}

@keyframes terminal-cursor {
    50% {
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .terminal-cursor {
        animation: none;
    }
}
</style>
