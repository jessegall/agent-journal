<script setup lang="ts">
import IconText from "@components/text/IconText.vue";
import TypeCase from "@components/tabs/TypeCase.vue";
import { pageComponent } from "@layouts/pageComponents";
import { translate } from "@shared/translate";
import TextBlocks from "@components/reader/TextBlocks.vue";
import ChatBubble from "../display/ChatBubble.vue";
import RecordCard from "../display/RecordCard.vue";
import AgentChangeLine from "./AgentChangeLine.vue";
import ChatBoundary from "./ChatBoundary.vue";
import ChatCardBars from "../list/ChatCardBars.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import HeldMessageLine from "./HeldMessageLine.vue";
import type {
    AgentMessageStateData,
    ChatCardEntryData,
    ChatHeldMessageData,
    ChatMessageEntryData,
    ChatMomentEntryData,
    ChatShowPage,
    StartedAgentStateData,
} from "@generated/types/chat";
import type { ChatEntry } from "../../chatEntries";
import AgentMessageBoxes from "../list/AgentMessageBoxes.vue";
import StartedAgentBoxes from "@domain/chat/components/started/StartedAgentBoxes.vue";
import BulkMessageCard from "../talk/BulkMessageCard.vue";
import type { CardPlaces } from "../../cardPlaces";

/**
 * What one turn of a conversation shows: a card, cards that stand in the chat as bars, records drawn by their own
 * domain, boxes of messages with agents or children, a message to several agents, marks, a compaction as a line across
 * the chat, a text the agent is still writing, or a message, of the viewer with what it waits for under it, or of
 * somebody else. A pressed mark is named by its id.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    turn: {
        entry: ChatEntry;
        marks: ChatEntry[];
        showsName: boolean;
        isNewest: boolean;
    };
    conversation: ChatShowPage["conversation"];
    agentMessageStates?: AgentMessageStateData[];
    childStates?: StartedAgentStateData[];
    newestChildIds?: ReadonlySet<string>;
    arrivedIds?: ReadonlySet<string>;
    cardPlaces?: CardPlaces;
    waitingIds?: readonly string[];
    held?: ChatHeldMessageData | null;
}>();

const emit = defineEmits<{
    readAgain: [entry: ChatCardEntryData];
    replyTo: [entry: ChatMessageEntryData];
    quote: [entry: ChatMessageEntryData];
    edit: [entry: ChatMessageEntryData];
    react: [entry: ChatMessageEntryData, reaction: string];
    openMark: [id: string];
    toggleCard: [entryId: string];
}>();

const WAITING = translate("chat.frontend.connection.waiting");
const NO_AGENT_STATES: AgentMessageStateData[] = [];
const NO_CHILD_STATES: StartedAgentStateData[] = [];

const NO_PLACES: CardPlaces = {
    emptyIds: new Set(),
    joinedIds: new Set(),
    openIds: new Set(),
    cards: new Map(),
};

// ----------[ State ]----------

const NONE: ReadonlySet<string> = new Set();

// ----------[ Methods ]----------

function alike<TEntry extends ChatEntry>({ type }: TEntry): TEntry[] {
    return props.turn.marks.filter((mark): mark is TEntry => mark.type === type);
}

function waitsElsewhere({ id }: ChatMessageEntryData): boolean {
    return props.waitingIds?.includes(id) ?? false;
}

function momentsOf(entries: ChatMomentEntryData[]) {
    return entries.map(({ id, at, href, author, moment }) => ({ id, at, href, mark: author.mark, moment }));
}
</script>

<template>
    <TypeCase :item="turn.entry">
        <template #card="{ item }">
            <template v-if="item.card.standsInChat">
                <ChatCardBars
                    :entries="alike(item)"
                    :places="cardPlaces ?? NO_PLACES"
                    @toggle="emit('toggleCard', $event)"
                />
            </template>
            <template v-else>
                <RecordCard :card="item.card" :quote="item.quote" @changed="emit('readAgain', item)" />
            </template>
        </template>
        <template #moment="{ item }">
            <component :is="pageComponent(item.moment.component)" :entries="momentsOf(alike(item))" />
        </template>
        <template #agent-message="{ item }">
            <AgentMessageBoxes :entries="alike(item)" :states="agentMessageStates ?? NO_AGENT_STATES" />
        </template>
        <template #work-message="{ item }">
            <StartedAgentBoxes
                :entries="alike(item)"
                :states="childStates ?? NO_CHILD_STATES"
                :newest-ids="newestChildIds ?? NONE"
                :arrived-ids="arrivedIds ?? NONE"
            />
        </template>
        <template #bulk-message="{ item }"><BulkMessageCard :entry="item" /></template>
        <template #agent-change="{ item }">
            <AgentChangeLine :change="item.change" :data-context-menu="item.contextMenu?.mark" />
        </template>
        <template #mark="{ item }">
            <template v-if="item.isBoundary">
                <ChatBoundary :text="item.text" :data-context-menu="item.contextMenu?.mark" />
            </template>
            <template v-else-if="turn.marks.length > 1">
                <ChatMarkGroup :marks="alike(item)" @open="emit('openMark', $event.id)" />
            </template>
            <template v-else>
                <ChatMarkLine :mark="item" @open="emit('openMark', item.id)" />
            </template>
        </template>
        <template #writing="{ item }">
            <ChatBubble :is-own="false" data-chat-reply>
                <TextBlocks :blocks="item.blocks" is-growing />
            </ChatBubble>
        </template>
        <template #message="{ item }">
            <template v-if="item.isByViewer">
                <div class="flex max-w-[78%] flex-col items-end gap-[3px] self-end">
                    <ChatMessage
                        :message="item"
                        :shows-name="false"
                        :is-newest="turn.isNewest"
                        :controls="conversation.messageControls"
                        @reply="emit('replyTo', item)"
                        @quote="emit('quote', item)"
                        @edit="emit('edit', item)"
                        @react="emit('react', item, $event)"
                    />
                    <template v-if="waitsElsewhere(item) || item.delivery.state === 'waiting'">
                        <IconText
                            icon="clock"
                            :text="waitsElsewhere(item) ? WAITING : item.delivery.label"
                            class="text-badge text-text-3"
                            data-chat-waiting
                        />
                    </template>
                </div>
            </template>
            <template v-else>
                <ChatMessage
                    :message="item"
                    :shows-name="turn.showsName"
                    :is-newest="turn.isNewest"
                    :controls="conversation.messageControls"
                    @reply="emit('replyTo', item)"
                    @quote="emit('quote', item)"
                    @react="emit('react', item, $event)"
                />
            </template>
            <template v-if="held?.messageId === item.id">
                <HeldMessageLine :held="held" />
            </template>
        </template>
    </TypeCase>
</template>
