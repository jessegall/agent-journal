<script setup lang="ts">
import { computed } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import RecordCard from "@components/display/RecordCard.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import type { ChatEntryData, ChatShowPage } from "@generated/types/chat";

/**
 * What one turn of a conversation shows: a card, marks, or a message of the viewer or of somebody else.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    turn: { entry: ChatEntryData; marks: ChatEntryData[]; continuesRun: boolean; showsReplyTo: boolean };
    conversation: NonNullable<ChatShowPage["conversation"]>;
}>();

const emit = defineEmits<{
    readAgain: [entry: ChatEntryData];
    replyTo: [entry: ChatEntryData];
    quote: [entry: ChatEntryData];
    react: [entry: ChatEntryData, reaction: string];
}>();

const openMark = defineModel<ChatEntryData | null>("openMark", { required: true });

// ----------[ Computed ]----------

const shape = computed(() => {
    const entry = props.turn.entry;

    if (entry.card !== null) return "card";
    if (entry.type === "mark") return props.turn.marks.length > 1 ? "marks" : "mark";

    return entry.isByViewer ? "ownMessage" : "message";
});
</script>

<template>
    <SwitchCase :value="shape">
        <template #card>
            <RecordCard :card="turn.entry.card!" @changed="emit('readAgain', turn.entry)" />
        </template>
        <template #marks>
            <ChatMarkGroup :marks="turn.marks" @open="openMark = $event" />
        </template>
        <template #mark>
            <ChatMarkLine :mark="turn.entry" @open="openMark = turn.entry" />
        </template>
        <template #ownMessage>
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
        <template #message>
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
    </SwitchCase>
</template>
