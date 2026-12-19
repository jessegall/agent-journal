<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import type { LocalProjectStartData } from "@generated/types/chat";

/**
 * New chat while it connects a project on the user's machine: the command to run in its folder, how long it works, and
 * Cancel, which withdraws it; once the folder is linked, only the title until the chat opens.
 */

// ----------[ Setup ]----------

defineProps<{
    start: LocalProjectStartData;
    isCancelling: boolean;
}>();

const emit = defineEmits<{
    cancel: [];
}>();
</script>

<template>
    <div class="flex flex-col gap-4" data-new-chat-connecting>
        <h2 class="m-0 text-body font-medium text-text">{{ start.connectingTitle }}</h2>
        <template v-if="start.command && start.expiresAt">
            <WaitingCommand
                :line="start.commandLine"
                :command="start.command"
                :copy-label="start.copyLabel"
                :copied-label="start.copiedLabel"
                :waiting-label="start.waitingLabel"
                :expires-label="start.expiresLabel"
                :expires-at="start.expiresAt"
            />
            <div class="flex">
                <GhostButton :pending="isCancelling" data-new-chat-cancel @click="emit('cancel')">
                    {{ start.cancelLabel }}
                </GhostButton>
            </div>
        </template>
    </div>
</template>
