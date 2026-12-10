<script setup lang="ts">
import { useHostKey } from "@shared/hostKey";
import type { ConversationHeaderData, TurnThinkingData } from "@generated/types/chat";
import Button from "@components/button/Button.vue";
import { useChatWindow } from "../../composables/useChatWindow";
import ChatPane from "./ChatPane.vue";

/**
 * The shown chat: its header from the page's conversation prop, and its members, unread count, running command and
 * diagnostics each from its own prop, so a change to one leaves the others where they are.
 */
const props = defineProps<{ conversation: ConversationHeaderData; thinking?: TurnThinkingData[] }>();

const { chat, canShowDiagnostics, showDiagnostics } = useChatWindow(() => props.conversation);
const hostKey = useHostKey();
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <div class="min-h-0 flex-1">
            <ChatPane v-if="chat" :chat="chat" :thinking="thinking" :protected-prop="hostKey" unread-prop="unreadCount" />
        </div>
        <template v-if="canShowDiagnostics">
            <div class="flex justify-center py-1">
                <Button variant="bordered" size="small" data-show-diagnostics @click="showDiagnostics">
                    Show diagnostics
                </Button>
            </div>
        </template>
    </div>
</template>
