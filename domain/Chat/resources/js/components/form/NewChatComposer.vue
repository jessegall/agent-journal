<script setup lang="ts">
import { useTemplateRef } from "vue";
import { translate } from "@shared/translate";
import MessageBox from "../../exports/MessageBox.vue";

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

const input = useTemplateRef<InstanceType<typeof MessageBox>>("input");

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
    <MessageBox
        ref="input"
        v-model:body="body"
        v-model:files="files"
        :placeholder="PLACEHOLDER"
        :send-label="SEND_LABEL"
        :is-sending="isSending"
        :is-sendable="isSendable"
        data-new-chat-composer
        @send="emit('send')"
    >
        <slot />
    </MessageBox>
</template>
