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
 * what it waits for under it while it waits, or of somebody else. A pressed mark is named by its id.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    turn: {
        entry: ChatEntryData;
        marks: ChatEntryData[];
        showsName: boolean;
        showsReplyTo: boolean;
        isNewest: boolean;
    };
    conversation: NonNullable<ChatShowPage["conversation"]>;
}>();

const emit = defineEmits<{
    readAgain: [entry: ChatEntryData];
    replyTo: [entry: ChatEntryData];
    quote: [entry: ChatEntryData];
    react: [entry: ChatEntryData, reaction: string];
    openMark: [id: string];
}>();

// ----------[ Computed ]----------

const entry = computed(() => props.turn.entry);

const shape = computed(() => {
    if (entry.value.card !== null) return "card";
    if (entry.value.isBoundary) return "boundary";
    if (entry.value.type === "mark") return props.turn.marks.length > 1 ? "marks" : "mark";

    return entry.value.isByViewer ? "ownMessage" : "message";
});

const isWaiting = computed(() => entry.value.delivery.state === "waiting");
</script>

<template>
    <SwitchCase :value="shape">
        <template #card>
            <RecordCard :card="entry.card!" @changed="emit('readAgain', entry)" />
        </template>
        <template #marks>
            <ChatMarkGroup :marks="turn.marks" @open="emit('openMark', $event.id)" />
        </template>
        <template #mark>
            <ChatMarkLine :mark="entry" @open="emit('openMark', entry.id)" />
        </template>
        <template #boundary>
            <ChatDivider :text="entry.text" :data-context-menu="entry.contextMenu?.mark" data-chat-boundary />
        </template>
        <template #ownMessage>
            <div class="flex max-w-[78%] flex-col items-end gap-[3px] self-end">
                <ChatMessage
                    :message="entry"
                    :shows-name="false"
                    :shows-reply-to="turn.showsReplyTo"
                    :is-newest="turn.isNewest"
                    @reply="emit('replyTo', entry)"
                    @quote="emit('quote', entry)"
                    :controls="conversation.messageControls"
                    @react="emit('react', entry, $event)"
                />
                <template v-if="isWaiting">
                    <IconText
                        icon="clock"
                        :text="entry.delivery.label"
                        class="text-badge text-text-3"
                        data-chat-waiting
                    />
                </template>
            </div>
        </template>
        <template #message>
            <ChatMessage
                :message="entry"
                :shows-name="turn.showsName"
                :shows-reply-to="turn.showsReplyTo"
                :is-newest="turn.isNewest"
                @reply="emit('replyTo', entry)"
                :controls="conversation.messageControls"
                @quote="emit('quote', entry)"
                @react="emit('react', entry, $event)"
            />
        </template>
    </SwitchCase>
</template>
