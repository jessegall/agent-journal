<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Chip from "@components/display/Chip.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatReplyData, ChatStopData } from "@generated/types/chat";

/**
 * The box a chat message is written in. Its one button sends what is written or, with nothing written, stops the turn
 * that runs. Enter sends and never stops; Escape cancels the reply first and, pressed twice, stops the turn.
 */
const props = withDefaults(
    defineProps<{
        placeholder: string;
        sendLabel: string;
        isSending: boolean;
        replyTo?: ChatReplyData | null;
        stop?: ChatStopData | null;
    }>(),
    {
        replyTo: null,
        stop: null,
    },
);
const body = defineModel<string>({ required: true });
const files = defineModel<File[]>("files", { default: () => [] });
const emit = defineEmits<{ send: []; cancelReply: []; stop: [] }>();

// The words of the line that shows the message being answered.
const REPLYING_TO_LABEL = "Replying to";
const CANCEL_REPLY_LABEL = "Cancel the reply";
const ATTACH_LABEL = "Attach files";
const REMOVE_FILE_LABEL = "Remove the file";
const FILES_NEED_TEXT = "Add a message to send your files";
const STOP_HINT = "Press Escape again to stop";

// Stop takes no click just after it appeared, or the second click on Send would stop the turn it started.
const STOP_READY_AFTER_MS = 500;

// How long the first Escape waits for the second.
const STOP_HINT_MS = 3000;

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

// What the one button does now: the first of these that holds.
const action = computed(() => {
    if (props.isSending) return "sending";
    if (hasText.value) return "send";
    if (props.stop === null) return "rest";

    return props.stop.isRequested ? "stopping" : "stop";
});
const isStop = computed(() => action.value === "stop" || action.value === "stopping");
const isBusy = computed(() => action.value === "sending" || action.value === "stopping");
const buttonLabel = computed(() => (isStop.value ? (props.stop?.label ?? "") : props.sendLabel));
const shownPlaceholder = computed(() => (files.value.length > 0 ? FILES_NEED_TEXT : props.placeholder));

const isStopReady = ref(false);
const isHintShown = ref(false);
let readyTimer: number | undefined;
let hintTimer: number | undefined;

function holdStop(): void {
    window.clearTimeout(readyTimer);
    isStopReady.value = false;
    if (action.value === "stop") readyTimer = window.setTimeout(() => (isStopReady.value = true), STOP_READY_AFTER_MS);
}

onMounted(holdStop);
watch(action, holdStop);

onBeforeUnmount(() => {
    window.clearTimeout(readyTimer);
    window.clearTimeout(hintTimer);
});

function hideHint(): void {
    window.clearTimeout(hintTimer);
    isHintShown.value = false;
}

function act(): void {
    if (action.value === "send") return send();
    if (action.value === "stop" && isStopReady.value) return emit("stop");

    focusField();
}

function pressEscape(): void {
    if (props.replyTo !== null) return emit("cancelReply");
    if (props.stop === null || props.stop.isRequested) return;

    if (isHintShown.value) {
        hideHint();

        return emit("stop");
    }

    isHintShown.value = true;
    hintTimer = window.setTimeout(hideHint, STOP_HINT_MS);
}

// A turn that ended takes its hint along.
watch(
    () => props.stop,
    (stop) => stop === null && hideHint(),
);
</script>

<template>
    <form
        :aria-label="placeholder"
        class="flex flex-col rounded-composer border border-border-3 bg-bg pt-2.5 pr-2.5 pb-1.5 pl-3"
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
            grows
            size="body"
            name="body"
            :rows="1"
            :placeholder="shownPlaceholder"
            :aria-label="placeholder"
            class="block w-full border-0 p-0.5"
            @keydown.enter.exact.prevent="send"
            @keydown.escape="pressEscape"
        />
        <div class="-mx-1 mt-2 flex h-7 items-center gap-1.5">
            <IconButton icon="attach" size="lg" :label="ATTACH_LABEL" data-chat-attach @click.stop="pickFiles" />
            <Input ref="picker" file multiple class="hidden" data-chat-file-picker @files="addPicked" />
            <span class="flex-1"></span>
            <template v-if="isHintShown">
                <span class="mr-1.5 text-small whitespace-nowrap text-text-3" role="status" data-chat-stop-hint>{{
                    STOP_HINT
                }}</span>
            </template>
            <IconButton
                :icon="isStop ? 'stop-filled' : 'enter'"
                size="lg"
                :label="buttonLabel"
                :strong="action === 'send'"
                :busy="isBusy"
                :data-chat-action="action"
                @click.stop="act"
            />
        </div>
    </form>
</template>
