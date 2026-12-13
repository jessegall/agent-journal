<script setup lang="ts">
import RecordCard from "@components/display/RecordCard.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import type { ChatEntryData, ChatShowPage } from "@generated/types/chat";

/**
 * What one turn of a conversation shows: a card, marks, or a message of the viewer or of somebody else.
 */
defineProps<{
    turn: { entry: ChatEntryData; marks: ChatEntryData[]; continuesRun: boolean; showsReplyTo: boolean };
    conversation: NonNullable<ChatShowPage["conversation"]>;
}>();
const openMark = defineModel<ChatEntryData | null>("openMark", { required: true });
const emit = defineEmits<{
    readAgain: [entry: ChatEntryData];
    replyTo: [entry: ChatEntryData];
    quote: [entry: ChatEntryData];
    react: [entry: ChatEntryData, reaction: string];
}>();
</script>

<template>
    <template v-if="turn.entry.card !== null">
        <RecordCard :card="turn.entry.card" @changed="emit('readAgain', turn.entry)" />
    </template>
    <template v-else-if="turn.entry.type === 'mark' && turn.marks.length > 1">
        <ChatMarkGroup :marks="turn.marks" @open="openMark = $event" />
    </template>
    <template v-else-if="turn.entry.type === 'mark'">
        <ChatMarkLine :mark="turn.entry" @open="openMark = turn.entry" />
    </template>
    <template v-else-if="turn.entry.isByViewer">
        <div class="group/own relative flex max-w-[78%] flex-col items-end gap-[3px] self-end">
            <ChatMessage
                :message="turn.entry"
                :continues-run="false"
                :shows-reply-to="turn.showsReplyTo"
                @reply="emit('replyTo', turn.entry)"
                @quote="emit('quote', turn.entry)"
                :reaction-choices="conversation.reactions"
                @react="emit('react', turn.entry, $event)"
            />
        </div>
    </template>
    <template v-else>
        <ChatMessage
            :message="turn.entry"
            :continues-run="turn.continuesRun"
            :shows-reply-to="turn.showsReplyTo"
            @reply="emit('replyTo', turn.entry)"
            :reaction-choices="conversation.reactions"
            @quote="emit('quote', turn.entry)"
            @react="emit('react', turn.entry, $event)"
        />
    </template>
</template>
