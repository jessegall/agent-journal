<script setup lang="ts">
import { useViewOption } from "@shared/useViewOption";
import ChatFileEditList from "../list/ChatFileEditList.vue";
import PanelViewMenu from "@components/menu/PanelViewMenu.vue";
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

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

const { chosen: look, option: lookOption } = useViewOption(`chat-panel-look:${props.panel.key}`, "Show as", [
    { key: "cards", label: "Cards" },
    { key: "flush", label: "Flush" },
]);

const { chosen: length, option: lengthOption } = useViewOption(`chat-panel-length:${props.panel.key}`, "Lines", [
    { key: "short", label: "5 lines a change" },
    { key: "all", label: "Every line" },
]);
</script>

<template>
    <PanelViewMenu :options="[lookOption, lengthOption]" />
    <ChatFileEditList
        :edits="items"
        :empty="panel.emptyNotice"
        :is-flush="look === 'flush'"
        :shows-every-line="length === 'all'"
    />
</template>
