<script setup lang="ts">
import ChatConversation from "../../exports/ChatConversation.vue";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * One chat: the tabs of the viewer's chats, its conversation, and the open panel's page beside it, drawn by the component
 * that panel names with the items its page sends.
 */

// ----------[ Setup ]----------

defineProps<
    Required<Pick<ChatShowPage, "layout" | "conversation" | "entries">> &
        Partial<
            Pick<
                ChatShowPage,
                "newestEntries" | "agentBar" | "agentMenu" | "agentActivity" | "agentText" | "dock" | "markDialog"
            >
        >
>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ChatPageLayout :layout="layout">
        <ChatConversation
            :conversation="conversation"
            :entries="entries"
            :newest-entries="newestEntries"
            :agent-bar="agentBar"
            :agent-menu="agentMenu"
            :agent-activity="agentActivity"
            :agent-text="agentText"
            :dock="dock"
            :mark-dialog="markDialog"
        />
        <template v-if="layout.panel.component" #panel>
            <component
                :is="pageComponent(layout.panel.component)"
                :panel="layout.openPanel"
                :layout="layout"
                :items="$attrs.items"
                :record="$attrs.record"
            />
        </template>
    </ChatPageLayout>
</template>
