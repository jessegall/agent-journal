<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Textarea from "@components/form/Textarea.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatReplyData } from "@generated/types/chat";

/**
 * The box a chat message is written in, as the design draws it: a rounded frame holding the text and a Send button
 * that fills once there is text, and above it the message being answered. Enter sends, Shift+Enter starts a new line.
 */
withDefaults(
    defineProps<{ placeholder: string; sendLabel: string; isSending: boolean; replyTo?: ChatReplyData | null }>(),
    {
        replyTo: null,
    },
);
const body = defineModel<string>({ required: true });
const emit = defineEmits<{ send: []; cancelReply: [] }>();

// The words of the line that shows the message being answered.
const REPLYING_TO_LABEL = "Replying to";
const CANCEL_REPLY_LABEL = "Cancel the reply";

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
        class="flex flex-col rounded-composer border border-border-3 bg-bg pt-2.5 pr-2.5 pb-2 pl-3"
        data-chat-composer
        @click="focusField"
        @submit.prevent="send"
    >
        <template v-if="replyTo !== null">
            <div
                class="mb-2 flex min-w-0 items-center gap-1.5 border-l-2 border-line pl-2 text-small text-text-3"
                data-chat-replying-to
            >
                <span class="flex-none">{{ REPLYING_TO_LABEL }}</span>
                <span class="flex-none font-medium text-text-2">{{ replyTo.authorName }}</span>
                <span class="min-w-0 flex-1 truncate">{{ replyTo.text }}</span>
                <IconButton
                    icon="close"
                    size="xs"
                    :label="CANCEL_REPLY_LABEL"
                    data-chat-cancel-reply
                    @click.stop="emit('cancelReply')"
                />
            </div>
        </template>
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
