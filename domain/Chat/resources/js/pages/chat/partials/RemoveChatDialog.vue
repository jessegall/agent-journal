<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import { remove as removeChat } from "@generated/routes/chat";
import { useAppContext } from "@shared/appContext";
import { router } from "@inertiajs/vue3";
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
const isPending = ref(false);
const refusal = ref<string>();

function remove(): void {
    if (isPending.value) {
        return;
    }

    isPending.value = true;
    refusal.value = undefined;
    const inboxId = props.inboxId;
    const agentIds = props.agentIds;

    router.visit(removeChat(), {
        data: { inboxId },
        onSuccess: () => {
            drafts.purgeChat(inboxId);
            useOpenChats(viewer.value.id ?? "guest").discard(agentIds);
            emit("close");
        },
        onError: (errors) => {
            refusal.value = Object.values(errors)[0];
        },
        onNetworkError: () => {
            refusal.value = "Could not request chat removal. Try again.";
        },
        onFinish: () => {
            isPending.value = false;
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
        @close="!isPending && emit('close')"
    >
        <p class="text-body text-text">
            This permanently removes the chat, its messages and their private chats, and stops anything still running in
            it.
        </p>
        <template v-if="refusal">
            <p class="text-small text-danger" role="alert">{{ refusal }}</p>
        </template>
        <template #footer>
            <Button variant="ghost" :disabled="isPending" data-cancel-chat-removal @click="emit('close')"
                >Cancel</Button
            >
            <Button variant="danger" :pending="isPending" data-confirm-chat-removal @click="remove">Remove chat</Button>
        </template>
    </Dialog>
</template>
