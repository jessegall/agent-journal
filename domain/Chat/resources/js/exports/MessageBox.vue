<script setup lang="ts">
import { useTemplateRef } from "vue";
import ComposerInput from "../components/form/ComposerInput.vue";

/**
 * A box for the first words to an agent, two rows high, with files and what the slot offers under them.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        placeholder: string;
        sendLabel: string;
        isSending: boolean;
        isSendable: boolean;
        focuses?: boolean;
    }>(),
    {
        focuses: true,
    },
);

const emit = defineEmits<{
    send: [];
}>();

const body = defineModel<string>("body", { required: true });
const files = defineModel<File[]>("files", { required: true });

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
        :aria-label="placeholder"
        class="flex w-full flex-col gap-2 rounded-composer border border-border-2 bg-raised p-2.5 focus-within:border-border-3"
        @submit.prevent="input?.send()"
    >
        <ComposerInput
            ref="input"
            v-model:body="body"
            v-model:files="files"
            :placeholder="placeholder"
            :send-label="sendLabel"
            :is-sending="isSending"
            idle-action="send"
            layout="box"
            :is-readonly="isSending"
            :is-sendable="isSendable"
            :focuses="focuses"
            disables-unavailable
            :action-attrs="{ 'data-new-chat-send': true }"
            @send="emit('send')"
        >
            <template #toolbar><slot /></template>
        </ComposerInput>
    </form>
</template>
