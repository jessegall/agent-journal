<script setup lang="ts">
import ToolbarRegion from "./partials/ToolbarRegion.vue";
import FocusModeBar from "@components/shell/FocusModeBar.vue";
import { useFocusMode } from "@shared/focusMode";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import type { ChatBesidePanel, ChatWindowData } from "@generated/types/chat";
import PanelContent from "@components/reader/PanelContent.vue";
import Splitter from "./partials/Splitter.vue";
import { provideHostProp } from "@shared/hostProp";
import { offerBeside, provideSidePanel } from "@shared/sidePanels";
import { agentPanelRecord, useChatSplit } from "../../composables/useChatSplit";
import ChatPart from "./ChatPart.vue";
import ChosenAgent from "./ChosenAgent.vue";

/**
 * One chat as its own page: the chat tabs in the bar on top, each a link to its chat's page, and the shown chat below;
 * a document opened from the chat splits the page, the chat on the left and the document on the right.
 */
const props = defineProps<{ chat: ChatWindowData; beside: ChatBesidePanel | null }>();

// The chat reads and reloads its own prop of this page, and shows once that prop was read for the viewer.
provideHostProp("chat");

const split = useChatSplit();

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
// Focus mode belongs to the chat: another page shows its bars again.
onBeforeUnmount(useFocusMode().leave);

// An address that names an agent's panel, such as the Agents page's Terminal, opens it beside the chat.
onMounted(() => {
    if (props.beside !== null) split.open(agentPanelRecord(props.beside));
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <FocusModeBar>
            <ToolbarRegion label="Chats" data-chat-bar>
                <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                    <ChosenAgent
                        :agents="chat.agents"
                        :next-agents="chat.nextAgents"
                        :selected-agent-id="chat.selectedAgentId"
                    />
                </div>
            </ToolbarRegion>
        </FocusModeBar>
        <div ref="page" class="flex min-h-0 flex-1">
            <!-- The conversation keeps the design's reading width, 760 px, centred under the full-width tabs. -->
            <div
                class="@container relative mx-auto min-h-0 w-full max-w-190"
                :style="split.shown.value ? { flexBasis: `${share * 100}%`, flexGrow: 0, flexShrink: 0 } : undefined"
                :class="split.shown.value ? '' : 'flex-1'"
            >
                <ChatPart v-bind="chat" />
            </div>
            <template v-if="split.shown.value">
                <Splitter v-model="share" axis="x" :span="page?.clientWidth ?? 1000" aria-label="Width of the chat" />
                <section
                    class="flex min-w-0 flex-1 flex-col border-l border-border bg-raised"
                    :aria-label="`${split.shown.value.label} beside the chat`"
                    data-chat-split
                    @keydown.esc.stop="split.close"
                >
                    <PanelContent
                        :record-type="split.shown.value.recordType"
                        :record-key="split.shown.value.recordKey"
                        @close="split.close"
                    />
                </section>
            </template>
        </div>
    </div>
</template>
