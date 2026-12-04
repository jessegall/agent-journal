<script setup lang="ts">
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import { remove as removeChat } from "@generated/routes/chat";
import { useAppContext } from "@shared/appContext";
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import { useMessageDrafts } from "../../../composables/useMessageDrafts";
import { useOpenChats } from "../../../composables/useOpenChats";

const props = defineProps<{ inboxId: string; agentIds: string[] }>();
const { viewer } = useAppContext();
const drafts = useMessageDrafts();
const isOpen = ref(false);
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
            isOpen.value = false;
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
    <IconButton
        icon="trash"
        label="Stop and remove chat"
        haspopup="dialog"
        :expanded="isOpen"
        class="self-end"
        data-remove-chat
        @click="isOpen = true"
    />
    <Dialog
        v-if="isOpen"
        :open="true"
        title="Stop and remove chat?"
        size="sm"
        initial-focus="[data-cancel-chat-removal]"
        @close="!isPending && (isOpen = false)"
    >
        <p class="text-body text-text">
            This stops the chat’s agents and subagents, then permanently removes the chat, its messages and their private
            chats.
        </p>
        <p v-if="refusal" class="text-small text-danger" role="alert">{{ refusal }}</p>
        <template #footer>
            <Button variant="ghost" :disabled="isPending" data-cancel-chat-removal @click="isOpen = false">Cancel</Button>
            <Button variant="danger" :pending="isPending" data-confirm-chat-removal @click="remove">Stop and remove</Button>
        </template>
    </Dialog>
</template>
