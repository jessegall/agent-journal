<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import ChildCards from "@components/layout/ChildCards.vue";
import ChatPins from "../../components/pin/ChatPins.vue";
import ChatConversation from "../../exports/ChatConversation.vue";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import { useArrivalPanel } from "../../composables/useArrivalPanel";
import { pageComponent } from "@layouts/pageComponents";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * One chat: the tabs of the viewer's chats, its conversation, and the open panel's page beside it, drawn by the component
 * that panel names with what its page sends. While the start of its agent plays alone, nothing stands around it.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const props =
    defineProps<
        Pick<
            ChatShowPage,
            | "layout"
            | "panel"
            | "cards"
            | "cardBadges"
            | "cardContents"
            | "openPanel"
            | "conversation"
            | "entries"
            | "newestEntries"
            | "agentBar"
            | "agentMenu"
            | "agentActivity"
            | "agentText"
            | "agentStarts"
            | "subagentStates"
            | "dock"
            | "pins"
            | "agentMessageStates"
        >
    >();

// ----------[ State ]----------

const conversationView = useTemplateRef<InstanceType<typeof ChatConversation>>("conversationView");
const isStartAlone = ref(false);

// ----------[ Composables ]----------

const { openArrival, allowOpening } = useArrivalPanel(
    () => props.layout.currentKey,
    () => props.panel,
);

// ----------[ Methods ]----------

function followStartShow(isAlone: boolean): void {
    isStartAlone.value = isAlone;
}
</script>

<template>
    <ChatPageLayout :layout="layout" :panel="panel" :is-alone="isStartAlone">
        <template #cards>
            <ChildCards
                :cards="cards"
                :badges="cardBadges"
                :contents="cardContents"
                :page-href="panel.closeHref ?? ''"
            />
        </template>
        <template #pins>
            <ChatPins :pins="pins" :chat-key="conversation.key" @emptied="conversationView?.focusMessageBox()" />
        </template>
        <ChatConversation
            ref="conversationView"
            :conversation="conversation"
            :entries="entries"
            :newest-entries="newestEntries"
            :agent-bar="agentBar"
            :agent-menu="agentMenu"
            :agent-activity="agentActivity"
            :agent-message-states="agentMessageStates"
            :agent-text="agentText"
            :agent-starts="agentStarts"
            :subagent-states="subagentStates"
            :dock="dock"
            @arrive="openArrival"
            @send="allowOpening"
            @start-show="followStartShow"
        />
        <template v-if="panel.component" #panel>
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
