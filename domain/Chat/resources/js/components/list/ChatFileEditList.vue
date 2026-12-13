<script setup lang="ts">
import ChatFileEdit from "./ChatFileEdit.vue";
import LoadedList from "@components/list/LoadedList.vue";
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

/**
 * The files a chat's agent changed, newest first, each a card or flush against the next.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        edits: ChatFileEditData[] | undefined;
        empty: ChatPanelData["emptyNotice"];
        isFlush?: boolean;
        showsEveryLine?: boolean;
    }>(),
    {
        isFlush: false,
        showsEveryLine: false,
    },
);
</script>

<template>
    <LoadedList v-slot="{ items }" :items="edits" :empty="empty">
        <ol class="flex flex-col" :class="isFlush ? '' : 'gap-3 p-3'" data-chat-file-edits>
            <template v-for="edit in items" :key="edit.key">
                <ChatFileEdit :edit="edit" :is-flush="isFlush" :shows-every-line="showsEveryLine" />
            </template>
        </ol>
    </LoadedList>
</template>
