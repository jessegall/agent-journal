<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import Textarea from "@components/form/Textarea.vue";
import ComposerAttach from "./ComposerAttach.vue";
import ComposerFiles from "./ComposerFiles.vue";
import ComposerInsertedLine from "./ComposerInsertedLine.vue";
import ComposerKeyLine from "./ComposerKeyLine.vue";
import WrittenText from "../display/WrittenText.vue";
import ComposerLine from "./ComposerLine.vue";
import type { ChatReplyData, ChatStopData } from "@generated/types/chat";
import { useMessageKeys } from "../../composables/useMessageKeys";
import { takePastedFiles } from "@shared/transferredFiles";
import { translate } from "@shared/translate";

/**
 * The box a chat message is written in, one line high until the text needs more. Its button sends the text or, without
 * text, stops the running turn; Enter only sends. Escape cancels the reply first and, pressed twice, stops the turn.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        placeholder: string;
        sendLabel: string;
        isSending: boolean;
        replyTo?: ChatReplyData | null;
        isEditing?: boolean;
        stop?: ChatStopData | null;
    }>(),
    {
        replyTo: null,
        isEditing: false,
        stop: null,
    },
);

const emit = defineEmits<{
    send: [];
    cancelReply: [];
    cancelEdit: [];
    editLast: [];
    stop: [];
}>();

const body = defineModel<string>({ required: true });
const files = defineModel<File[]>("files", { default: () => [] });

const REPLYING_TO_LABEL = translate("chat.frontend.form.composer.replying_to");
const CANCEL_REPLY_LABEL = translate("chat.frontend.form.composer.cancel_the_reply");
const EDITING_LABEL = translate("chat.frontend.form.composer.editing");
const CANCEL_EDIT_LABEL = translate("chat.frontend.form.composer.cancel_the_edit");
const STOP_HINT = translate("chat.frontend.form.composer.press_escape_again_to");
const STOP_READY_AFTER_MS = 500;
const STOP_HINT_MS = 3000;

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");
const isStopReady = ref(false);
const isHintShown = ref(false);
const isExpanded = ref(false);
let readyTimer: number | undefined;
let hintTimer: number | undefined;

// ----------[ Composables ]----------

const { insertion, foundKey, isInsertionOpen, insert, removeFoundKey } = useMessageKeys(body, field);

// ----------[ Computed ]----------

const hasText = computed(() => body.value.trim() !== "");
const hasContent = computed(() => hasText.value || files.value.length > 0);

const action = computed(() => {
    if (props.isSending) return "sending";
    if (hasContent.value) return "send";
    if (props.stop === null) return "rest";

    return props.stop.isRequested ? "stopping" : "stop";
});

const isActionShown = computed(() => action.value !== "rest");
const isStop = computed(() => action.value === "stop" || action.value === "stopping");
const isBusy = computed(() => action.value === "sending" || action.value === "stopping");
const buttonLabel = computed(() => (isStop.value ? (props.stop?.label ?? "") : props.sendLabel));

// ----------[ Watchers ]----------

watch(action, holdStop);
watch(body, fitLayout, { flush: "post" });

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

function addPicked(picked: File[]): void {
    files.value = [...files.value, ...picked];
    focusField();
}

function removeFile(index: number): void {
    files.value = files.value.filter((_, location) => location !== index);
}

function focusField(): void {
    field.value?.focus();
}

function send(): void {
    if (action.value === "send" && foundKey.value === null) emit("send");
}

function holdStop(): void {
    window.clearTimeout(readyTimer);
    isStopReady.value = false;
    if (action.value === "stop") readyTimer = window.setTimeout(() => (isStopReady.value = true), STOP_READY_AFTER_MS);
}

function fitLayout(text: string): void {
    if (text === "") {
        isExpanded.value = false;

        return;
    }

    isExpanded.value = isExpanded.value || text.includes("\n") || isFieldWrapped();
}

function isFieldWrapped(): boolean {
    const element = field.value?.element;

    if (!element) return false;

    const lineHeight = Number.parseFloat(getComputedStyle(element).lineHeight);

    return element.scrollHeight > lineHeight * 1.5;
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
    if (props.isEditing) return emit("cancelEdit");
    if (props.replyTo !== null) return emit("cancelReply");
    if (props.stop === null || props.stop.isRequested) return;

    if (isHintShown.value) {
        hideHint();

        return emit("stop");
    }

    isHintShown.value = true;
    hintTimer = window.setTimeout(hideHint, STOP_HINT_MS);
}

/** Arrow up in an empty box takes the last message sent back to change it. */
function pressUp(event: KeyboardEvent): void {
    if (body.value !== "" || files.value.length > 0 || props.isEditing) return;

    event.preventDefault();
    emit("editLast");
}

// ----------[ Exports ]----------

defineExpose({
    focus: focusField,
});
</script>

<template>
    <form
        :aria-label="placeholder"
        class="flex flex-col rounded-composer border border-border-3 bg-bg py-1.5 pr-1.5 pl-2"
        data-chat-composer
        :data-expanded="isExpanded || undefined"
        @click="focusField"
        @submit.prevent="send"
    >
        <template v-if="isEditing">
            <ComposerLine class="mx-1 mt-1 mb-2" data-chat-editing>
                <span class="min-w-0 flex-1 truncate">{{ EDITING_LABEL }}</span>
                <CloseButton size="xs" :label="CANCEL_EDIT_LABEL" @click.stop="emit('cancelEdit')" />
            </ComposerLine>
        </template>
        <template v-if="replyTo">
            <ComposerLine class="mx-1 mt-1 mb-2" data-chat-replying-to>
                <span class="flex-none">{{ REPLYING_TO_LABEL }}</span>
                <span class="flex-none font-medium text-text-2">{{ replyTo.authorName }}</span>
                <WrittenText class="min-w-0 flex-1 truncate" :text="replyTo.text" />
                <CloseButton
                    size="xs"
                    :label="CANCEL_REPLY_LABEL"
                    data-chat-cancel-reply
                    @click.stop="emit('cancelReply')"
                />
            </ComposerLine>
        </template>
        <template v-if="isHintShown">
            <ComposerLine class="mx-1 mt-1 mb-2" role="status" data-chat-stop-hint>{{ STOP_HINT }}</ComposerLine>
        </template>
        <template v-if="foundKey !== null">
            <ComposerKeyLine
                class="mx-1 mt-1 mb-2"
                :is-savable="insertion !== null"
                @remove="removeFoundKey"
                @save="isInsertionOpen = true"
            />
        </template>
        <ComposerInsertedLine :text="body" />
        <template v-if="files.length > 0">
            <ComposerFiles :files="files" @remove-file="removeFile" />
        </template>
        <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-1.5" :class="{ 'gap-y-2': isExpanded }">
            <span class="col-start-1 flex items-center" :class="{ 'row-start-2': isExpanded }" @click.stop>
                <ComposerAttach @add="addPicked" />
                <template v-if="insertion">
                    <PageComponent
                        :named="insertion"
                        v-model:open="isInsertionOpen"
                        :found-key="foundKey"
                        @insert="insert"
                    />
                </template>
            </span>
            <Textarea
                @keydown.up.exact="pressUp"
                ref="field"
                v-model="body"
                bare
                grows
                size="body"
                name="body"
                :rows="1"
                :placeholder="placeholder"
                :aria-label="placeholder"
                class="block w-full border-0 p-0.5"
                :class="isExpanded ? 'col-span-3 col-start-1 row-start-1' : 'col-start-2'"
                @keydown.enter.exact.prevent="send"
                @keydown.escape="pressEscape"
                @paste="takePastedFiles($event, addPicked)"
            />
            <template v-if="isActionShown">
                <span class="col-start-3 flex" :class="{ 'row-start-2': isExpanded }" data-chat-action-place>
                    <IconButton
                        :icon="isStop ? 'stop-filled' : 'enter'"
                        size="lg"
                        :label="buttonLabel"
                        :strong="action === 'send'"
                        :busy="isBusy"
                        :data-chat-action="action"
                        @click.stop="act"
                    />
                </span>
            </template>
        </div>
    </form>
</template>
