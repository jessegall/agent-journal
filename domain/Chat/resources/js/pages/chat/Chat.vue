<script setup lang="ts">
import { setLayoutProps } from '@inertiajs/vue3';
import type { ChatWindowData } from '@generated/types/chat';
import { provideHostProp } from '@library/hostProp';
import { provideWindowKey } from '@library/useWindowQuery';
import { CHAT_STATE_KEY } from '../../chatChoice';
import ChatPart from './ChatPart.vue';
import ChosenAgent from './ChosenAgent.vue';

/**
 * One chat as its own page: the chat tabs in the bar on top, each a link to its chat's page, and the shown chat below.
 */
defineProps<{ chat: ChatWindowData }>();

setLayoutProps({ title: 'Chat' });
// The chat reads and reloads its own prop of this page, and shows once that prop was read for the viewer.
provideHostProp('chat');
// Its own fields, such as the dock's next page, travel in the request headers under the chat's key.
provideWindowKey(CHAT_STATE_KEY);
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <div class="flex h-[38px] flex-none items-center gap-1 border-b border-border pr-3 text-body" role="region" aria-label="Chats" data-chat-bar>
            <div class="flex h-full min-w-0 flex-1 items-center overflow-hidden">
                <ChosenAgent
                    :agents="chat.agents"
                    :next-agents="chat.nextAgents"
                    :is-setup-required="chat.isSetupRequired"
                    :main-agent-id="chat.mainAgentId"
                    :selected-agent-id="chat.selectedAgentId"
                />
            </div>
        </div>
        <!-- The conversation keeps the design's reading width, 760 px, centred under the full-width tabs. -->
        <div class="@container relative mx-auto min-h-0 w-full max-w-190 flex-1">
            <ChatPart v-bind="chat" />
        </div>
    </div>
</template>
