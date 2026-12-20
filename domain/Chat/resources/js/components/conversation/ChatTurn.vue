<script setup lang="ts">
import IconText from "@components/text/IconText.vue";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import RecordCard from "../display/RecordCard.vue";
import ChatDivider from "./ChatDivider.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import type { ChatEntryData, ChatShowPage } from "@generated/types/chat";

/**
 * What one turn of a conversation shows: a card, marks, a compaction as a quiet line, or a message of the viewer, with
 * what it waits for under it while it waits, or of somebody else. Opening a mark selects it by its id.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    turn: { entry: ChatEntryData; marks: ChatEntryData[]; showsName: boolean; showsReplyTo: boolean };
    conversation: NonNullable<ChatShowPage["conversation"]>;
    isNewest: boolean;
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

const isWaiting = computed(() => props.turn.entry.delivery.state === "waiting");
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
            <ChatDivider :text="turn.entry.text" :data-context-menu="turn.entry.contextMenu?.mark" data-chat-boundary />
        </template>
        <template #ownMessage>
            <div class="flex max-w-[78%] flex-col items-end gap-[3px] self-end">
                <ChatMessage
                    :message="turn.entry"
                    :shows-name="false"
                    :shows-reply-to="turn.showsReplyTo"
                    :is-newest="isNewest"
                    @reply="emit('replyTo', turn.entry)"
                    @quote="emit('quote', turn.entry)"
                    :controls="conversation.messageControls"
                    @react="emit('react', turn.entry, $event)"
                />
                <template v-if="isWaiting">
                    <IconText
                        icon="clock"
                        :text="turn.entry.delivery.label"
                        class="text-badge text-text-3"
                        data-chat-waiting
                    />
                </template>
            </div>
        </template>
        <template #message>
            <ChatMessage
                :message="turn.entry"
                :shows-name="turn.showsName"
                :shows-reply-to="turn.showsReplyTo"
                :is-newest="isNewest"
                @reply="emit('replyTo', turn.entry)"
                :controls="conversation.messageControls"
                @quote="emit('quote', turn.entry)"
                @react="emit('react', turn.entry, $event)"
            />
        </template>
    </SwitchCase>
</template>
