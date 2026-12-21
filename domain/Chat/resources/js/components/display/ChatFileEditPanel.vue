<script setup lang="ts">
import LoadedList from "@components/list/LoadedList.vue";
import ChatFileEditList from "../list/ChatFileEditList.vue";
import PanelViewMenu from "@components/menu/PanelViewMenu.vue";
import type { ChatEditedFileData, ChatPanelData } from "@generated/types/chat";
import { useFileEditViewOptions } from "../../composables/useFileEditViewOptions";

/**
 * The changed files and view options in the panel beside the chat.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: ChatPanelData;
    items?: ChatEditedFileData[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { openByDefault, showsWholeFile, options } = useFileEditViewOptions("panel");
</script>

<template>
    <PanelViewMenu :options="options" />
    <LoadedList v-slot="{ items: files }" :items="items" :empty="panel.emptyNotice">
        <ChatFileEditList :files="files" :open-by-default="openByDefault" :shows-whole-file="showsWholeFile" follows-newest />
    </LoadedList>
</template>
