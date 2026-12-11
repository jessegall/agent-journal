<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import Textarea from "@components/form/Textarea.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The box a chat message is written in, as the design draws it: a rounded frame holding the text and a Send button
 * that fills once there is text. Enter sends, Shift+Enter starts a new line.
 */
defineProps<{ placeholder: string; sendLabel: string; isSending: boolean }>();
const body = defineModel<string>({ required: true });
const emit = defineEmits<{ send: [] }>();

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");
const hasText = computed(() => body.value.trim() !== "");

function focusField(): void {
    (field.value?.$el as HTMLElement | undefined)?.focus();
}

function send(): void {
    if (hasText.value) emit("send");
}
</script>

<template>
    <form
        :aria-label="placeholder"
        class="mb-3.5 flex flex-col rounded-composer border border-border-3 bg-bg pt-2.5 pr-2.5 pb-2 pl-3"
        data-chat-composer
        @click="focusField"
        @submit.prevent="send"
    >
        <Textarea
            ref="field"
            v-model="body"
            bare
            size="body"
            name="body"
            :rows="1"
            :placeholder="placeholder"
            :aria-label="placeholder"
            class="block w-full border-0 p-0.5"
            @keydown.enter.exact.prevent="send"
        />
        <div class="mt-2 flex items-center gap-1.5">
            <span class="flex-1"></span>
            <Button type="submit" size="small" variant="quiet-to-primary" :filled="hasText" :pending="isSending">
                <Icon name="arrow" :size="14" />
                {{ sendLabel }}
            </Button>
        </div>
    </form>
</template>
