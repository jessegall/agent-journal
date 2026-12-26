<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import ViewMenu from "@components/menu/ViewMenu.vue";
import type { ChatEditedFileData } from "@generated/types/chat";
import ChatFileEditList from "@domain/chat/components/list/ChatFileEditList.vue";
import { useFileEditViewOptions } from "@domain/chat/composables/useFileEditViewOptions";

/**
 * The files a child changed, each opening to its changes, under the lines it added and removed in all.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: ChatEditedFileData[];
}>();

// ----------[ Composables ]----------

const { openByDefault, showsWholeFile, options } = useFileEditViewOptions("child");

// ----------[ Computed ]----------

const added = computed(() => props.files.reduce((sum, file) => sum + file.added, 0));
const removed = computed(() => props.files.reduce((sum, file) => sum + file.removed, 0));
</script>

<template>
    <div data-started-agent-files>
        <div class="flex flex-wrap items-center gap-2 px-4 py-1 text-small text-text-3 tabular-nums">
            <span>{{ translate("chat.frontend.display.started_agent_files.count", { count: files.length }) }}</span>
            <span class="text-tone-good">+{{ added }}</span>
            <span class="text-danger">−{{ removed }}</span>
            <ViewMenu :label="translate('chat.frontend.display.file_edit_view.files')" :options="options" />
        </div>
        <ChatFileEditList :files="files" :open-by-default="openByDefault" :shows-whole-file="showsWholeFile" />
    </div>
</template>
