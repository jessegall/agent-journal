<script setup lang="ts">
import PanelConversation from "@domain/chat/exports/PanelConversation.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { translate } from "@shared/translate";
import type { CodeChatData } from "@generated/types/code";

/**
 * The panel Chat of the editor: the whole conversation of the chosen chat, or a way to choose or start one.
 */

// ----------[ Setup ]----------

defineProps<{
    chat: CodeChatData | null;
    newChatHref: string;
    focusRequest: number;
}>();

const emit = defineEmits<{
    change: [];
}>();

const CHOOSE = translate("code.frontend.chat.choose");
</script>

<template>
    <template v-if="chat">
        <PanelConversation :chat-key="chat.inboxId" :focus-request="focusRequest">
            <template #gone>
                <EmptyState density="panel" icon="speech" :title="CHOOSE">
                    <SecondaryButton @click="emit('change')">{{ CHOOSE }}</SecondaryButton>
                </EmptyState>
            </template>
        </PanelConversation>
    </template>
    <template v-else>
        <div class="flex h-full flex-col justify-center">
            <EmptyState density="panel" icon="speech" :title="CHOOSE">
                <div class="flex justify-center gap-2">
                    <PrimaryButton data-editor-choose-chat @click="emit('change')">{{ CHOOSE }}</PrimaryButton>
                    <SecondaryButton :href="newChatHref" data-editor-new-chat>
                        {{ translate("code.frontend.chat.new") }}
                    </SecondaryButton>
                </div>
            </EmptyState>
        </div>
    </template>
</template>
