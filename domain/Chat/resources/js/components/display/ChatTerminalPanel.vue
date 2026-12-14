<script setup lang="ts">
import ChatTerminalLine from "./ChatTerminalLine.vue";
import { reactive, useTemplateRef, watch } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useViewOption } from "@shared/useViewOption";
import PanelViewMenu from "@components/menu/PanelViewMenu.vue";
import type { ChatLayoutData, ChatPanelData, ChatTerminalLineData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * The terminal beside a chat: every command its agents ran, one line each and the newest at the bottom, above a prompt
 * that waits. It is dark in both colour schemes; choosing a line opens the whole command with what it printed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    layout: ChatLayoutData;
    items?: ChatTerminalLineData[];
}>();

// ----------[ State ]----------

const screen = useTemplateRef<HTMLElement>("screen");
const turnedKeys = reactive(new Set<string>());

// ----------[ Composables ]----------

const { chosen: detail, option } = useViewOption(
    `chat-panel-detail:${props.panel.key}`,
    translate("chat.frontend.display.terminal_panel.show"),
    [
        { key: "lines", label: translate("chat.frontend.display.terminal_panel.one_line_each") },
        { key: "open", label: translate("chat.frontend.display.terminal_panel.with_output") },
    ],
);

// ----------[ Watchers ]----------

watch(detail, () => turnedKeys.clear());

// ----------[ Lifecycle ]----------

useFollowBottom(screen, () => props.items?.length);

// ----------[ Methods ]----------

function isOpen(line: ChatTerminalLineData): boolean {
    return (detail.value === "open") !== turnedKeys.has(line.key);
}

function turn(line: ChatTerminalLineData): void {
    if (!turnedKeys.delete(line.key)) turnedKeys.add(line.key);
}
</script>

<template>
    <PanelViewMenu :options="[option]" />
    <div
        ref="screen"
        class="absolute inset-0 overflow-y-auto bg-term py-2 font-mono text-[12px] leading-[1.65] text-term-text"
        data-chat-terminal
    >
        <ol>
            <template v-for="line in items" :key="line.key">
                <ChatTerminalLine :line="line" :is-open="isOpen(line)" @turn="turn(line)" />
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
