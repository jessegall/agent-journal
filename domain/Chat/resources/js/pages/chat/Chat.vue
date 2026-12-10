<script setup lang="ts">
import ToolbarRegion from "./partials/ToolbarRegion.vue";
import { useFocusMode } from "@shared/focusMode";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import { router } from "@inertiajs/vue3";
import type { ChatPageTargetData, ChatPanelData, ConversationHeaderData, TurnThinkingData } from "@generated/types/chat";
import { show as chatPage } from "@generated/routes/chat";
import { pageComponent } from "@layouts/pageComponents";
import PanelContent from "@components/reader/PanelContent.vue";
import Splitter from "./partials/Splitter.vue";
import BesidePanel from "./partials/BesidePanel.vue";
import { provideHostKey } from "@shared/hostKey";
import { offerBeside, provideSidePanel } from "@shared/sidePanels";
import { useChatSplit } from "../../composables/useChatSplit";
import { provideChatReload } from "../../composables/useChatReload";
import { provideChatScrollScopes } from "../../composables/useChatScrollScopes";
import ChatSection from "./ChatSection.vue";
import SelectedAgent from "./SelectedAgent.vue";

/**
 * One chat as its own page: the chat tabs in the bar on top, each a link to its chat's page, and the shown chat below;
 * a document opened from the chat splits the page, the chat on the left and the document on the right. A child page of
 * the chat, such as an agent's terminal at its own address, sends its panel and the data it draws.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    conversation: ConversationHeaderData;
    thinking: TurnThinkingData[];
    target?: ChatPageTargetData;
    panel: ChatPanelData | null;
}>();
const panelView = computed(() => (props.panel === null ? null : pageComponent(props.panel.component)));
const isSplit = computed(() => panelView.value !== null || split.shown.value !== null);

// The chat reads and reloads its own prop of this page, and shows once that prop was read for the viewer.
provideHostKey("conversation");
provideChatScrollScopes(provideChatReload());

const split = useChatSplit();
const shownSplit = split.shown;

const page = useTemplateRef<HTMLElement>("page");
const chatShare = ref(0.5);
const share = computed({
    get: () => chatShare.value,
    set: (next: number) => (chatShare.value = Math.min(0.7, Math.max(0.3, next))),
});

provideSidePanel({
    backLabel: null,
    back: split.close,
    close: split.close,
    move: { label: "Open in the side panel", icon: "pop-out", run: split.toPanel },
});
onBeforeUnmount(
    offerBeside({
        label: "Beside the chat",
        show: (recordType, recordKey, label) => split.open({ recordType, recordKey, label }),
    }),
);
onBeforeUnmount(split.close);
const focusMode = useFocusMode();
onMounted(focusMode.offer);
onBeforeUnmount(focusMode.leave);

// Closing a child page's panel goes back to the chat's own address.
function closePanel(): void {
    if (props.conversation.selectedInboxId !== undefined)
        router.visit(chatPage(props.conversation.selectedInboxId).url, { preserveScroll: true });
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <ToolbarRegion label="Chats" data-chat-bar>
            <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                <SelectedAgent
                    :selected-agents="conversation.selectedAgents"
                    :selected-agent-id="conversation.selectedAgentId"
                />
            </div>
        </ToolbarRegion>
        <div ref="page" class="flex min-h-0 flex-1">
            <!-- The conversation keeps the design's reading width, 760 px, centred under the full-width tabs. -->
            <div
                class="@container relative mx-auto min-h-0 w-full max-w-190"
                :style="isSplit ? { flexBasis: `${share * 100}%`, flexGrow: 0, flexShrink: 0 } : undefined"
                :class="isSplit ? '' : 'flex-1'"
            >
                <ChatSection :conversation="conversation" :thinking="thinking" />
            </div>
            <template v-if="panel && panelView">
                <Splitter v-model="share" axis="x" :span="page?.clientWidth ?? 1000" aria-label="Width of the chat" />
                <BesidePanel :label="`${panel.label} beside the chat`" data-chat-split @close="closePanel">
                    <component :is="panelView" v-bind="{ ...$attrs, agentId: panel.agentId }" @close="closePanel" />
                </BesidePanel>
            </template>
            <template v-else-if="shownSplit">
                <Splitter v-model="share" axis="x" :span="page?.clientWidth ?? 1000" aria-label="Width of the chat" />
                <BesidePanel :label="`${shownSplit.label} beside the chat`" data-chat-split @close="split.close">
                    <PanelContent
                        :record-type="shownSplit.recordType"
                        :record-key="shownSplit.recordKey"
                        @close="split.close"
                    />
                </BesidePanel>
            </template>
        </div>
    </div>
</template>
