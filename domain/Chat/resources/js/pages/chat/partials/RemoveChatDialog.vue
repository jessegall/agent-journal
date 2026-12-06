<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import { remove as removeChat } from "@generated/routes/chat";
import { useAppContext } from "@shared/appContext";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { ref } from "vue";
import { useMessageDrafts } from "../../../composables/useMessageDrafts";
import { useOpenChats } from "../../../composables/useOpenChats";

/**
 * Asks before removing a chat whose session has stopped, then removes the chat, its messages and their private chats
 * and stops whatever still runs in it; the agent menu opens it.
 */
const props = defineProps<{ inboxId: string; agentIds: string[] }>();
const emit = defineEmits<{ close: [] }>();
const { viewer } = useAppContext();
const drafts = useMessageDrafts();
const { form, send, retry, uncertain, checkingReceipt } = useKeyedForm();
let requestKey = newRequestId();
const refusal = ref<string>();

function remove(): void {
    if (form.processing) {
        return;
    }

    refusal.value = undefined;
    if (uncertain.value !== undefined) {
        void retry();

        return;
    }

    const inboxId = props.inboxId;
    const agentIds = props.agentIds;

    send(removeChat(), { inboxId }, requestKey, {
        onAccepted: () => {
            drafts.purgeChat(inboxId);
            useOpenChats(viewer.value.id ?? "guest").discard(agentIds);
            emit("close");
        },
        onRefused: (reason) => {
            refusal.value = reason ?? undefined;
            requestKey = newRequestId();
        },
        onUncertain: () => {
            refusal.value = "The journal did not confirm the chat removal.";
        },
    });
}
</script>

<template>
    <Dialog
        :open="true"
        title="Remove chat?"
        size="sm"
        initial-focus="[data-cancel-chat-removal]"
        @close="!form.processing && emit('close')"
    >
        <p class="text-body text-text">
            This permanently removes the chat, its messages and their private chats, and stops anything still running in
            it.
        </p>
        <template v-if="form.errors.command || refusal">
            <p class="text-small text-danger" role="alert">{{ form.errors.command ?? refusal }}</p>
        </template>
        <template #footer>
            <Button variant="ghost" :disabled="form.processing" data-cancel-chat-removal @click="emit('close')"
                >Cancel</Button
            >
            <Button variant="danger" :pending="form.processing || checkingReceipt" data-confirm-chat-removal @click="remove">{{ uncertain ? "Check removal" : "Remove chat" }}</Button>
        </template>
    </Dialog>
</template>
