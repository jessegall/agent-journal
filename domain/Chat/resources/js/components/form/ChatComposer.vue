<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import ComposerFiles from "./ComposerFiles.vue";
import ComposerLine from "./ComposerLine.vue";
import type { ChatReplyData, ChatStopData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * The box a chat message is written in, with the agent's status in its foot. Its one button sends what is written or,
 * with nothing written, stops the turn that runs. Enter sends only when the button would, and never stops; Escape cancels
 * the reply first and, pressed twice, stops the turn, its hint standing in the status's place while it shows.
 */

// ----------[ Setup ]----------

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

const emit = defineEmits<{
    send: [];
    cancelReply: [];
    stop: [];
}>();

const body = defineModel<string>({ required: true });
const files = defineModel<File[]>("files", { default: () => [] });

const REPLYING_TO_LABEL = translate("chat.frontend.form.composer.replying_to");
const CANCEL_REPLY_LABEL = translate("chat.frontend.form.composer.cancel_the_reply");
const ATTACH_LABEL = translate("chat.frontend.form.composer.attach_files");
const FILES_NEED_TEXT = translate("chat.frontend.form.composer.add_a_message_to");
const STOP_HINT = translate("chat.frontend.form.composer.press_escape_again_to");
const STOP_READY_AFTER_MS = 500;
const STOP_HINT_MS = 3000;

// ----------[ State ]----------

const picker = useTemplateRef<InstanceType<typeof Input>>("picker");
const field = useTemplateRef<InstanceType<typeof Textarea>>("field");
const isStopReady = ref(false);
const isHintShown = ref(false);
let readyTimer: number | undefined;
let hintTimer: number | undefined;

// ----------[ Computed ]----------

const hasText = computed(() => body.value.trim() !== "");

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

// ----------[ Watchers ]----------

watch(action, holdStop);

watch(
    () => props.stop,
    (stop) => stop === null && hideHint(),
);

// ----------[ Lifecycle ]----------

onMounted(focusField);
onMounted(holdStop);

onBeforeUnmount(() => {
    window.clearTimeout(readyTimer);
    window.clearTimeout(hintTimer);
});

// ----------[ Methods ]----------

function pickFiles(): void {
    picker.value?.openFilePicker();
}

function addPicked(picked: File[]): void {
    files.value = [...files.value, ...picked];
}

function removeFile(index: number): void {
    files.value = files.value.filter((_, location) => location !== index);
}

function focusField(): void {
    field.value?.focus();
}

function send(): void {
    if (action.value === "send") emit("send");
}

function holdStop(): void {
    window.clearTimeout(readyTimer);
    isStopReady.value = false;
    if (action.value === "stop") readyTimer = window.setTimeout(() => (isStopReady.value = true), STOP_READY_AFTER_MS);
}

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

// ----------[ Exports ]----------

defineExpose({
    focus: focusField,
});
</script>

<template>
    <form
        :aria-label="placeholder"
        class="flex flex-col rounded-composer border border-border-3 bg-bg pt-2.5 pr-2.5 pb-1.5 pl-3"
        data-chat-composer
        @click="focusField"
        @submit.prevent="send"
    >
        <template v-if="replyTo">
            <ComposerLine class="mb-2" data-chat-replying-to>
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
            </ComposerLine>
        </template>
        <template v-if="files.length > 0">
            <ComposerFiles :files="files" @remove-file="removeFile" />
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
            <div class="flex min-w-0 flex-1 items-center" data-chat-composer-status>
                <template v-if="isHintShown">
                    <span class="min-w-0 truncate text-small text-text-3" role="status" data-chat-stop-hint>
                        {{ STOP_HINT }}
                    </span>
                </template>
                <template v-else>
                    <slot name="status" />
                </template>
            </div>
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
