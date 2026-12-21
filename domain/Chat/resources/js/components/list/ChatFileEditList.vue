<script setup lang="ts">
import { onMounted, shallowRef, useTemplateRef } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import ChatEditedFile from "./ChatEditedFile.vue";
import type { ChatEditedFileData } from "@generated/types/chat";

/**
 * The expandable files changed by a chat's agent, with optional scrolling to the newest change.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: ChatEditedFileData[];
    openByDefault: boolean;
    showsWholeFile: boolean;
    followsNewest?: boolean;
}>();

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const pane = shallowRef<HTMLElement | null>(null);

// ----------[ Lifecycle ]----------

useFollowBottom(pane, () => props.files.at(-1)?.edits[0].key);
onMounted(() => {
    if (props.followsNewest) pane.value = list.value?.closest<HTMLElement>("[scroll-region]") ?? null;
});
</script>

<template>
    <ol ref="list" class="min-w-0 border-t border-line" data-chat-file-edits>
        <template v-for="file in files" :key="file.path">
            <ChatEditedFile :file="file" :open-by-default="openByDefault" :shows-whole-file="showsWholeFile" />
        </template>
    </ol>
</template>
