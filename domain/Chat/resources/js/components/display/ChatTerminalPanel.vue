<script setup lang="ts">
import ChatTerminalLine from "./ChatTerminalLine.vue";
import { reactive, watch } from "vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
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

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const turnedKeys = reactive(new Set<string>());

// ----------[ Composables ]----------

const { chosen: detail, option } = useViewOption(
    `chat-panel-detail:${props.panel.key}`,
    translate("chat.frontend.display.terminal_panel.show"),
    [
        { value: "lines", label: translate("chat.frontend.display.terminal_panel.one_line_each") },
        { value: "open", label: translate("chat.frontend.display.terminal_panel.with_output") },
    ],
);

// ----------[ Watchers ]----------

watch(detail, () => turnedKeys.clear());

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
    <div class="absolute inset-0" data-chat-terminal>
        <TerminalScreen :content="items?.length" has-prompt>
            <ol class="pt-2">
                <template v-for="line in items" :key="line.key">
                    <ChatTerminalLine :line="line" :is-open="isOpen(line)" @turn="turn(line)" />
                </template>
            </ol>
        </TerminalScreen>
    </div>
</template>
