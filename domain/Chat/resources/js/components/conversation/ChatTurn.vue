<script setup lang="ts">
import { computed } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import RecordCard from "@components/display/RecordCard.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import type { ChatEntryData, ChatShowPage } from "@generated/types/chat";

/**
 * What one turn of a conversation shows: a card, marks, a compaction as one line across the whole width, or a message of
 * the viewer or of somebody else. Opening a mark selects it by its id.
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

const openMark = defineModel<string | null>("openMark", { required: true });

// ----------[ Computed ]----------

const shape = computed(() => {
    const entry = props.turn.entry;

    if (entry.card !== null) return "card";
    if (entry.isBoundary) return "boundary";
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
            <ChatMarkGroup :marks="turn.marks" @open="openMark = $event.id" />
        </template>
        <template #mark>
            <ChatMarkLine :mark="turn.entry" @open="openMark = turn.entry.id" />
        </template>
        <template #boundary>
            <div
                class="w-full border-y border-line py-2 text-center text-small text-text-3"
                role="separator"
                :data-context-menu="turn.entry.contextMenu ?? undefined"
                data-chat-boundary
            >
                {{ turn.entry.text }}
            </div>
        </template>
        <template #ownMessage>
            <div class="group/own relative flex max-w-[78%] flex-col items-end gap-[3px] self-end">
                <ChatMessage
                    :message="turn.entry"
                    :continues-run="false"
                    :shows-reply-to="turn.showsReplyTo"
                    @reply="emit('replyTo', turn.entry)"
                    @quote="emit('quote', turn.entry)"
                    :controls="conversation.messageControls"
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
                :controls="conversation.messageControls"
                @quote="emit('quote', turn.entry)"
                @react="emit('react', turn.entry, $event)"
            />
        </template>
    </SwitchCase>
</template>
