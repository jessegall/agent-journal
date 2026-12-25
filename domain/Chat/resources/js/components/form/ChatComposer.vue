<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import ComposerInput from "./ComposerInput.vue";
import WrittenText from "../display/WrittenText.vue";
import ComposerLine from "./ComposerLine.vue";
import type { ChatReplyData, ChatStopData } from "@generated/types/chat";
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

const input = useTemplateRef<InstanceType<typeof ComposerInput>>("input");
const isStopReady = ref(false);
const isHintShown = ref(false);
const isExpanded = ref(false);
let readyTimer: number | undefined;
let hintTimer: number | undefined;

// ----------[ Computed ]----------

const idleAction = computed(() => {
    if (props.stop === null) return "rest";

    return props.stop.isRequested ? "stopping" : "stop";
});

const action = computed(() => input.value?.action);

// ----------[ Watchers ]----------

watch(action, holdStop);

watch(
    () => props.stop,
    (stop) => stop === null && hideHint(),
);

// ----------[ Lifecycle ]----------

onMounted(holdStop);

onBeforeUnmount(() => {
    window.clearTimeout(readyTimer);
    window.clearTimeout(hintTimer);
});

// ----------[ Methods ]----------

function focusField(): void {
    input.value?.focus();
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

function pressStop(): void {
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
        @submit.prevent="input?.send()"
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
        <ComposerInput
            ref="input"
            v-model:body="body"
            v-model:files="files"
            v-model:expanded="isExpanded"
            :placeholder="placeholder"
            :send-label="sendLabel"
            :stop-label="stop?.label"
            :is-sending="isSending"
            :idle-action="idleAction"
            :rows="1"
            key-line-class="mx-1 mt-1 mb-2"
            :grid-class="
                isExpanded
                    ? 'grid-cols-[auto_minmax(0,1fr)_auto] gap-x-1.5 gap-y-2'
                    : 'grid-cols-[auto_minmax(0,1fr)_auto] gap-x-1.5'
            "
            :controls="[
                { part: 'attachments', class: isExpanded ? 'col-start-1 row-start-2' : 'col-start-1' },
                { part: 'field', class: isExpanded ? 'col-span-3 col-start-1 row-start-1 p-0.5' : 'col-start-2 p-0.5' },
                { part: 'action', class: isExpanded ? 'col-start-3 row-start-2' : 'col-start-3' },
            ]"
            @send="emit('send')"
            @stop="pressStop"
            @escape="pressEscape"
            @up="pressUp"
        />
    </form>
</template>
