<script setup lang="ts">
import { computed, onMounted, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Chip from "@components/display/Chip.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatReplyData } from "@generated/types/chat";

/**
 * The box a chat message is written in, as the design draws it: a rounded frame holding the text and a Send button
 * that fills once there is text, a way to attach files, and above it the message being answered and the files chosen. Enter sends, Shift+Enter starts a new line.
 */
withDefaults(
    defineProps<{ placeholder: string; sendLabel: string; isSending: boolean; replyTo?: ChatReplyData | null }>(),
    {
        replyTo: null,
    },
);
const body = defineModel<string>({ required: true });
const files = defineModel<File[]>("files", { default: () => [] });
const emit = defineEmits<{ send: []; cancelReply: [] }>();

// The words of the line that shows the message being answered.
const REPLYING_TO_LABEL = "Replying to";
const CANCEL_REPLY_LABEL = "Cancel the reply";
const ATTACH_LABEL = "Attach files";
const REMOVE_FILE_LABEL = "Remove the file";

const picker = useTemplateRef<InstanceType<typeof Input>>("picker");

function pickFiles(): void {
    picker.value?.openFilePicker();
}

// Files picked join those already chosen.
function addPicked(picked: File[]): void {
    files.value = [...files.value, ...picked];
}

function removeFile(index: number): void {
    files.value = files.value.filter((_, location) => location !== index);
}

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");
const hasText = computed(() => body.value.trim() !== "");

function focusField(): void {
    field.value?.focus();
}

// The composer takes the keyboard when the chat opens, so typing goes straight into a message.
onMounted(focusField);
defineExpose({ focus: focusField });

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
        <template v-if="files.length > 0">
            <ul class="mb-2 flex flex-wrap gap-1.5" data-chat-files>
                <template v-for="(file, index) in files" :key="`${file.name}-${index}`">
                    <li>
                        <Chip class="flex items-center gap-1">
                            <Icon name="attach" :size="12" />
                            <span class="max-w-[24ch] truncate">{{ file.name }}</span>
                            <IconButton
                                icon="close"
                                size="xs"
                                :label="REMOVE_FILE_LABEL"
                                @click.stop="removeFile(index)"
                            />
                        </Chip>
                    </li>
                </template>
            </ul>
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
            <IconButton icon="attach" size="sm" :label="ATTACH_LABEL" data-chat-attach @click.stop="pickFiles" />
            <Input ref="picker" file multiple class="hidden" data-chat-file-picker @files="addPicked" />
            <span class="flex-1"></span>
            <Button type="submit" size="small" variant="quiet-to-primary" :filled="hasText" :pending="isSending">
                <Icon name="arrow" :size="14" />
                {{ sendLabel }}
            </Button>
        </div>
    </form>
</template>
