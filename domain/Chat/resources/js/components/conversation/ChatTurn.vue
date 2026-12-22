<script setup lang="ts">
import IconText from "@components/text/IconText.vue";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { pageComponent } from "@layouts/pageComponents";
import RecordCard from "../display/RecordCard.vue";
import ChatBoundary from "./ChatBoundary.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import type { AgentMessageStateData, ChatEntryData, ChatShowPage, SubagentStateData } from "@generated/types/chat";
import AgentMessageBoxes from "../list/AgentMessageBoxes.vue";
import SubagentBoxes from "../subagent/SubagentBoxes.vue";

/**
 * What one turn of a conversation shows: a card, records drawn by their own domain, boxes of messages between agents or with subagents, marks, a compaction as a line across the chat, or a message of the viewer, with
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
    agentMessageStates?: AgentMessageStateData[];
    subagentStates?: SubagentStateData[];
    newestSubagentIds?: ReadonlySet<string>;
    arrivedIds?: ReadonlySet<string>;
}>();

const emit = defineEmits<{
    readAgain: [entry: ChatEntryData];
    replyTo: [entry: ChatEntryData];
    quote: [entry: ChatEntryData];
    edit: [entry: ChatEntryData];
    react: [entry: ChatEntryData, reaction: string];
    openMark: [id: string];
}>();

// ----------[ State ]----------

const NONE: ReadonlySet<string> = new Set();

// ----------[ Computed ]----------

const entry = computed(() => props.turn.entry);

const shape = computed(() => {
    if (entry.value.card !== null) return "card";
    if (entry.value.moment) return "moments";
    if (entry.value.type === "agent-message") return "agentMessages";
    if (entry.value.type === "subagent-message") return "subagentMessages";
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
        <template #moments>
            <component :is="pageComponent(entry.moment!.component)" :entries="turn.marks" />
        </template>
        <template #agentMessages>
            <AgentMessageBoxes :entries="turn.marks" :states="agentMessageStates" />
        </template>
        <template #subagentMessages>
            <SubagentBoxes
                :entries="turn.marks"
                :states="subagentStates ?? []"
                :newest-ids="newestSubagentIds ?? NONE"
                :arrived-ids="arrivedIds ?? NONE"
            />
        </template>
        <template #marks>
            <ChatMarkGroup :marks="turn.marks" @open="emit('openMark', $event.id)" />
        </template>
        <template #mark>
            <ChatMarkLine :mark="entry" @open="emit('openMark', entry.id)" />
        </template>
        <template #boundary>
            <ChatBoundary :text="entry.text" :data-context-menu="entry.contextMenu?.mark" />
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
                    @edit="emit('edit', entry)"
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
