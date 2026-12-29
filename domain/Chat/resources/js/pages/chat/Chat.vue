<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import CardPlaceButtons from "@components/layout/CardPlaceButtons.vue";
import ChildCardContent from "@components/layout/ChildCardContent.vue";
import ChildCards from "@components/layout/ChildCards.vue";
import ChatConnectionLine from "../../components/layout/ChatConnectionLine.vue";
import ChatPins from "../../components/pin/ChatPins.vue";
import ChatConversation from "../../exports/ChatConversation.vue";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import { cardInPanel } from "../../cardInPanel";
import { useArrivalPanel } from "../../composables/useArrivalPanel";
import { useCardBadges } from "../../composables/useCardBadges";
import { pageComponent } from "@layouts/pageComponents";
import { moveCard } from "@shared/useCardPlace";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * One chat: the tabs of the viewer's chats, its conversation, and the open panel's page beside it, drawn by the component
 * that panel names with what its page sends. While the start of its agent plays alone, only the header stands above it.
 */

// ----------[ Types ]----------

type ShownParts = Pick<
    ChatShowPage,
    | "layout"
    | "panel"
    | "cards"
    | "cardBadges"
    | "cardContents"
    | "openPanel"
    | "conversation"
    | "wordsOffers"
    | "messageExtensions"
    | "entries"
    | "newestEntries"
    | "agentBar"
    | "agentTurn"
    | "agentMenu"
    | "agentUsage"
    | "agentActivity"
    | "agentText"
    | "agentStarts"
    | "connection"
    | "childStates"
    | "dock"
    | "dockOverflow"
    | "pins"
    | "agentMessageStates"
    | "missedReplies"
>;

// ----------[ Setup ]----------

const props = defineProps<ShownParts>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const conversationView = useTemplateRef<InstanceType<typeof ChatConversation>>("conversationView");
const isStartAlone = ref(false);

// ----------[ Composables ]----------

const { openArrival, allowOpening } = useArrivalPanel(
    () => props.layout.currentKey,
    () => props.panel,
);

const shownBadges = useCardBadges(() => props.cardBadges);

// ----------[ Computed ]----------

const tabCard = computed(() => cardInPanel(props.cards, props.panel));

// ----------[ Methods ]----------

function followStartShow(isAlone: boolean): void {
    isStartAlone.value = isAlone;
}
</script>

<template>
    <ChatPageLayout :layout="layout" :panel="panel" :is-alone="isStartAlone">
        <template #cards>
            <template v-if="connection"><ChatConnectionLine :connection="connection" /></template>
            <ChildCards
                :cards="cards"
                :badges="shownBadges"
                :contents="cardContents"
                :page-href="panel.closeHref ?? ''"
                :open-tab="tabCard?.key"
            />
        </template>
        <template #pins>
            <ChatPins :pins="pins" :chat-key="conversation.key" @emptied="conversationView?.focusMessageBox()" />
        </template>
        <ChatConversation
            ref="conversationView"
            :conversation="conversation"
            :words-offers="wordsOffers"
            :message-extensions="messageExtensions"
            :entries="entries"
            :newest-entries="newestEntries"
            :agent-bar="agentBar"
            :agent-turn="agentTurn"
            :agent-menu="agentMenu"
            :agent-usage="agentUsage"
            :agent-activity="agentActivity"
            :agent-message-states="agentMessageStates"
            :missed-replies="missedReplies"
            :agent-text="agentText"
            :agent-starts="agentStarts"
            :connection="connection"
            :child-states="childStates"
            :dock="dock"
            :dock-overflow="dockOverflow"
            @arrive="openArrival"
            @send="allowOpening"
            @start-show="followStartShow"
        />
        <template v-if="tabCard" #panelActions>
            <CardPlaceButtons :card="tabCard" @move="moveCard(tabCard, $event)" />
        </template>
        <template v-if="tabCard" #panel>
            <ChildCardContent :key="tabCard.key" :card="tabCard" :content="cardContents?.[tabCard.key]" is-open />
        </template>
        <template v-else-if="panel.component" #panel>
            <component
                :is="pageComponent(panel.component)"
                :key="openPanel?.key"
                v-bind="$attrs"
                :panel="openPanel"
                :layout="layout"
            />
        </template>
    </ChatPageLayout>
</template>
