<script setup lang="ts">
import { useTemplateRef } from "vue";
import ChatPins from "../../components/pin/ChatPins.vue";
import ChatConversation from "../../exports/ChatConversation.vue";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import { useArrivalPanel } from "../../composables/useArrivalPanel";
import { pageComponent } from "@layouts/pageComponents";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * One chat: the tabs of the viewer's chats, its conversation, and the open panel's page beside it, drawn by the component
 * that panel names with what its page sends.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Required<Pick<ChatShowPage, "layout" | "conversation" | "entries">> &
        Partial<
            Pick<
                ChatShowPage,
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
        >
>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const conversationView = useTemplateRef<InstanceType<typeof ChatConversation>>("conversationView");

// ----------[ Composables ]----------

const { openArrival, allowOpening } = useArrivalPanel(() => props.layout);
</script>

<template>
    <ChatPageLayout :layout="layout">
        <template #pins>
            <ChatPins :pins="pins ?? []" :chat-key="conversation.key" @emptied="conversationView?.focusMessageBox()" />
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
        />
        <template v-if="layout.panel.component" #panel>
            <component
                :is="pageComponent(layout.panel.component)"
                :key="layout.openPanel?.key"
                v-bind="$attrs"
                :panel="layout.openPanel"
                :layout="layout"
            />
        </template>
    </ChatPageLayout>
</template>
