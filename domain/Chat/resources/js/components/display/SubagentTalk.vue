<script setup lang="ts">
import type { ChatEntryData } from "@generated/types/chat";
import SubagentBox from "../subagent/SubagentBox.vue";

/**
 * The conversation cards of one subagent in the order the messages were written.
 */

// ----------[ Setup ]----------

defineProps<{
    messages: ChatEntryData[];
    litId: string | null;
}>();
</script>

<template>
    <ol class="@container flex flex-col gap-4 px-4 pt-4 pb-5" data-subagent-talk>
        <template v-for="(message, index) in messages" :key="message.id">
            <li
                class="relative min-w-0"
                :class="{ 'chat-message-lit': message.id === litId }"
                :data-message-id="message.id"
            >
                <SubagentBox
                    :entries="[message]"
                    :state="null"
                    :title="null"
                    :is-last="index === messages.length - 1"
                />
            </li>
        </template>
    </ol>
</template>
