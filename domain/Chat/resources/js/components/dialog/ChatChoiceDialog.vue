<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { ChatNoticeData } from "@generated/types/chat";

/**
 * The choice of a chat whose terminal is closed, over the chat alone: the command that opens it again, and the button
 * that goes on without it or why there is none.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: ChatNoticeData | null;
    open: boolean;
    leavesFocus: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <template v-if="notice?.choice">
        <Dialog
            position="pane"
            size="sm"
            :title="notice.choice.title"
            :open="open"
            :leaves-focus="leavesFocus"
            @close="emit('close')"
        >
            <div class="flex flex-col items-start gap-3 px-4 pt-3 pb-4" data-chat-choice>
                <template v-if="notice.command">
                    <TerminalCommand class="self-stretch" :command="notice.command" />
                </template>
                <p class="m-0 text-small text-text-2" data-chat-choice-place v-text="notice.choice.place" />
                <template v-if="notice.action">
                    <PageActionButton :action="notice.action" :pending="notice.isBusy" is-primary />
                </template>
                <template v-if="notice.blocker">
                    <span class="text-small text-text-2" data-chat-choice-blocker v-text="notice.blocker" />
                </template>
            </div>
        </Dialog>
    </template>
</template>
