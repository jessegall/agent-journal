<script setup lang="ts">
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import type { ChatEntryData, ChatReplyData } from "@generated/types/chat";
import MessageReplyLine from "../conversation/MessageReplyLine.vue";
import WrittenText from "../display/WrittenText.vue";
import MessageFiles from "./MessageFiles.vue";

/** The reply, files and words in a chat message. */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    html?: string;
    blocks?: ChatEntryData["textBlocks"];
    replyTo?: ChatReplyData | null;
    attachments?: ChatEntryData["attachments"];
    files?: File[];
    isWritten?: boolean;
    removesFileMargin?: boolean;
}>();
</script>

<template>
    <MessageReplyLine v-if="replyTo" :message="replyTo" />
    <MessageFiles
        v-if="attachments?.length || files?.length"
        :attachments="attachments"
        :files="files"
        :class="{ 'mb-0': removesFileMargin && !text }"
    />
    <div class="contents" data-message-text>
        <slot name="text">
            <template v-if="isWritten">
                <p v-if="text" class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">
                    <WrittenText :text="text" />
                </p>
            </template>
            <template v-else-if="blocks?.length"><TextBlocks :blocks="blocks" /></template>
            <template v-else-if="html !== undefined"><RichText class="text-body" :html="html" /></template>
        </slot>
    </div>
</template>
