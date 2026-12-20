<script setup lang="ts">
import { useViewOption } from "@shared/useViewOption";
import ChatActivityList from "../list/ChatActivityList.vue";
import PanelViewMenu from "@components/menu/PanelViewMenu.vue";
import type { ChatActivityData, ChatLayoutData, ChatPanelData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * A panel beside a chat that lists what its agents did: the activity, the subagents and the terminal, each line alone
 * or open to its input and output, as the viewer chose.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    layout: ChatLayoutData;
    items?: ChatActivityData[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { chosen: detail, option } = useViewOption(
    `chat-panel-detail:${props.panel.key}`,
    translate("chat.frontend.display.activity_panel.show"),
    [
        { value: "lines", label: translate("chat.frontend.display.activity_panel.one_line_each") },
        { value: "open", label: translate("chat.frontend.display.activity_panel.with_input_and_output") },
    ],
);
</script>

<template>
    <PanelViewMenu :options="[option]" />
    <ChatActivityList
        :lines="items"
        :empty="panel.emptyNotice"
        :input-label="layout.inputLabel"
        :output-label="layout.outputLabel"
        :no-output-text="layout.noOutputText"
        :is-open-by-default="detail === 'open'"
    />
</template>
