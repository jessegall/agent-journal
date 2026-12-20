<script setup lang="ts">
import ChatFileEdit from "./ChatFileEdit.vue";
import type { ChatFileEditData } from "@generated/types/chat";

/**
 * The files a chat's agent changed, newest first, each a card or flush against the next.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        edits: ChatFileEditData[];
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
    <ol class="flex flex-col" :class="isFlush ? '' : 'gap-3 p-3'" data-chat-file-edits>
        <template v-for="edit in edits" :key="edit.key">
            <ChatFileEdit :edit="edit" :is-flush="isFlush" :shows-every-line="showsEveryLine" />
        </template>
    </ol>
</template>
