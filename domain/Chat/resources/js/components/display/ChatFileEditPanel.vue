<script setup lang="ts">
import { useViewOption } from "@shared/useViewOption";
import LoadedList from "@components/list/LoadedList.vue";
import ChatFileEditList from "../list/ChatFileEditList.vue";
import PanelViewMenu from "@components/menu/PanelViewMenu.vue";
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * The panel beside a chat that lists the files its agents changed, as cards or flush, with five lines of each change
 * or all of them, as the viewer chose.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    items?: ChatFileEditData[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { chosen: look, option: lookOption } = useViewOption(
    `chat-panel-look:${props.panel.key}`,
    translate("chat.frontend.display.file_edit_panel.show_as"),
    [
        { value: "cards", label: translate("chat.frontend.display.file_edit_panel.cards") },
        { value: "flush", label: translate("chat.frontend.display.file_edit_panel.flush") },
    ],
);

const { chosen: length, option: lengthOption } = useViewOption(
    `chat-panel-length:${props.panel.key}`,
    translate("chat.frontend.display.file_edit_panel.lines"),
    [
        { value: "short", label: translate("chat.frontend.display.file_edit_panel.5_lines_a_change") },
        { value: "all", label: translate("chat.frontend.display.file_edit_panel.every_line") },
    ],
);
</script>

<template>
    <PanelViewMenu :options="[lookOption, lengthOption]" />
    <LoadedList v-slot="{ items: edits }" :items="items" :empty="panel.emptyNotice">
        <ChatFileEditList :edits="edits" :is-flush="look === 'flush'" :shows-every-line="length === 'all'" />
    </LoadedList>
</template>
