<script setup lang="ts">
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import MessageReplyLine from "../conversation/MessageReplyLine.vue";
import WrittenMessage from "../display/WrittenMessage.vue";
import MessageFiles from "./MessageFiles.vue";

/** The reply, files and words in a chat message. */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    html?: string;
    blocks?: ChatMessageEntryData["textBlocks"];
    replyTo?: ChatReplyData | null;
    attachments?: ChatMessageEntryData["attachments"];
    files?: File[];
    places?: ChatMessageEntryData["places"];
    isWritten?: boolean;
    removesFileMargin?: boolean;
}>();
</script>

<template>
    <template v-if="replyTo">
        <MessageReplyLine :message="replyTo" />
    </template>
    <template v-if="attachments?.length || files?.length">
        <MessageFiles :attachments="attachments" :files="files" :class="{ 'mb-0': removesFileMargin && !text }" />
    </template>
    <div class="contents" data-message-text>
        <slot name="text">
            <template v-if="isWritten">
                <template v-if="text">
                    <WrittenMessage :key="text" :text="text" :places="places" :blocks="blocks" />
                </template>
            </template>
            <template v-else-if="blocks?.length"><TextBlocks :blocks="blocks" /></template>
            <template v-else-if="html"><RichText class="text-body" :html="html" /></template>
        </slot>
    </div>
</template>
