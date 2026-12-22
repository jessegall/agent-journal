<script setup lang="ts">
import { useTemplateRef } from "vue";
import { translate } from "@shared/translate";
import ComposerInput from "./ComposerInput.vue";

/**
 * The first message and the toolbar that sets up the new chat.
 */

// ----------[ Setup ]----------

defineProps<{
    isSending: boolean;
    isSendable: boolean;
}>();

const emit = defineEmits<{
    send: [];
}>();

const body = defineModel<string>("body", { required: true });
const files = defineModel<File[]>("files", { required: true });

const PLACEHOLDER = translate("chat.frontend.new_chat.placeholder");
const SEND_LABEL = translate("chat.frontend.new_chat.send");

// ----------[ State ]----------

const input = useTemplateRef<InstanceType<typeof ComposerInput>>("input");

// ----------[ Methods ]----------

function focus(): void {
    input.value?.focus();
}

// ----------[ Exports ]----------

defineExpose({
    focus,
});
</script>

<template>
    <form
        :aria-label="PLACEHOLDER"
        class="flex w-full flex-col gap-2 rounded-composer border border-border-2 bg-raised p-2.5 focus-within:border-border-3"
        data-new-chat-composer
        @submit.prevent="input?.send()"
    >
        <ComposerInput
            ref="input"
            v-model:body="body"
            v-model:files="files"
            :placeholder="PLACEHOLDER"
            :send-label="SEND_LABEL"
            :is-sending="isSending"
            idle-action="send"
            :rows="2"
            :is-readonly="isSending"
            :is-sendable="isSendable"
            disables-unavailable
            files-class="order-first"
            key-line-class="mx-1"
            grid-class="grid-cols-[minmax(0,1fr)_auto_auto] gap-x-0.5 gap-y-2"
            :controls="[
                { part: 'field', class: 'col-span-3 col-start-1 row-start-1 max-h-[40vh] px-1 pt-0.5' },
                { part: 'toolbar', class: 'col-start-1 row-start-2' },
                { part: 'attachments', class: 'col-start-2 row-start-2' },
                { part: 'action', class: 'col-start-3 row-start-2' },
            ]"
            :action-attrs="{ 'data-new-chat-send': true }"
            @send="emit('send')"
        >
            <template #toolbar><slot /></template>
        </ComposerInput>
    </form>
</template>
