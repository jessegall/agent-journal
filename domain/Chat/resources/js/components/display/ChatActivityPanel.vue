<script setup lang="ts">
import { useViewOption } from "@shared/useViewOption";
import LoadedList from "@components/list/LoadedList.vue";
import ChatActivityItem from "../list/ChatActivityItem.vue";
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
    <LoadedList v-slot="{ items: lines }" :items="items" :empty="panel.emptyNotice">
        <ol data-chat-activity>
            <template v-for="line in lines" :key="line.key">
                <ChatActivityItem :line="line" :labels="layout" :is-open-by-default="detail === 'open'" />
            </template>
        </ol>
    </LoadedList>
</template>
