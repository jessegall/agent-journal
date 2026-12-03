<script setup lang="ts">
import AgentsAtWorkButton from "./partials/AgentsAtWorkButton.vue";
import { setLayoutProps } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, useTemplateRef } from "vue";
import type { ChatWindowData } from "@generated/types/chat";
import PanelContent from "@library/PanelContent";
import Splitter from "@library/Splitter";
import { provideHostProp } from "@library/hostProp";
import { offerBeside, provideSidePanel } from "@library/sidePanels";
import { useChatSplit } from "../../composables/useChatSplit";
import ChatPart from "./ChatPart.vue";
import ChosenAgent from "./ChosenAgent.vue";

/**
 * One chat as its own page: the chat tabs in the bar on top, each a link to its chat's page, and the shown chat below;
 * a document opened from the chat splits the page, the chat on the left and the document on the right.
 */
defineProps<{ chat: ChatWindowData }>();

setLayoutProps({ title: "Chat" });
// The chat reads and reloads its own prop of this page, and shows once that prop was read for the viewer.
provideHostProp("chat");

const split = useChatSplit();

// The panel of the agents the chosen agent dispatched: panels/AgentsAtWork.vue of this domain.
const AGENTS_AT_WORK = "chat.agents-at-work";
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
    move: { label: "Open", run: split.toPanel },
});
onBeforeUnmount(
    offerBeside({
        label: "Beside the chat",
        show: (recordType, recordKey, label) => split.open({ recordType, recordKey, label }),
    }),
);
onBeforeUnmount(split.close);
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <div
            class="flex h-[38px] flex-none items-center gap-1 border-b border-border pr-3 text-body"
            role="region"
            aria-label="Chats"
            data-chat-bar
        >
            <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                <ChosenAgent
                    :agents="chat.agents"
                    :next-agents="chat.nextAgents"
                    :selected-agent-id="chat.selectedAgentId"
                />
            </div>
            <template v-if="chat.selectedAgentId">
                <AgentsAtWorkButton
                    :agent-id="chat.selectedAgentId"
                    @open="
                        split.open({
                            recordType: AGENTS_AT_WORK,
                            recordKey: chat.selectedAgentId,
                            label: 'Agents at work',
                        })
                    "
                />
            </template>
        </div>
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
