<script setup lang="ts">
import DeliveryStrip from "./DeliveryStrip.vue";
import type { ConversationIntent } from "../../../composables/useConversationIntents";
import { UNKNOWN_OUTCOME_TEXT } from "../../../composables/useConversationIntents";
import Button from "@components/button/Button.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * One of the user's own sends still settling: Sending while its request is out, Checking while the conversation is
 * read again after an answer that never came, and, when that read did not show it, that it could not be confirmed,
 * with Check again and a link to History. It has no message id yet, so it offers no reply, docking or reading.
 */
defineProps<{ intent: ConversationIntent }>();

const emit = defineEmits<{ confirmAgain: [intent: ConversationIntent] }>();

const statusLabels: Record<ConversationIntent["status"], string> = {
    sending: "Sending…",
    confirmed: "Sent",
    uncertain: "Checking whether it was sent…",
    unknown: UNKNOWN_OUTCOME_TEXT,
};
</script>

<template>
    <div class="flex max-w-[78%] flex-col items-end gap-[3px] self-end">
        <p class="rounded-[10px_10px_4px_10px] bg-bubble px-3 py-2 text-body whitespace-pre-wrap text-text opacity-70">
            {{ intent.text }}
        </p>
        <DeliveryStrip>
            <span class="inline-flex items-center gap-1.5">
                <template v-if="intent.status === 'sending' || intent.status === 'uncertain'">
                    <Spinner />
                </template>
                {{ statusLabels[intent.status] }}
            </span>
            <template v-if="intent.status === 'unknown'">
                <Button size="small" variant="ghost" @click="emit('confirmAgain', intent)">Check again</Button>
            </template>
        </DeliveryStrip>
    </div>
</template>
