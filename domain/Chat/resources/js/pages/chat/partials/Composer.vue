<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import { onPurge } from "@shared/protectedView";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import FilePicker from "./FilePicker.vue";
import IconButton from "@components/button/IconButton.vue";
import { useComposerHeight } from "../../../composables/useComposerHeight";
import { useConversationIntents, type ReplyTarget } from "../../../composables/useConversationIntents";
import { useMessageDrafts } from "../../../composables/useMessageDrafts";

/**
 * Writes and sends the user's message to the chosen agent, keeping a draft per chat across chats and reloads, with the
 * files attached to it, and sends it only to the session the user saw.
 */
const props = defineProps<{
    draftKey: string;
    agent: string | null;
    addresseeName: string | null;
    sessionId: string | null;
    inboxId: string;
    replyingTo: ReplyTarget | null;
    conversationProp: string;
    editorWorkingVersion?: number;
    // The agent whose turn Stop ends, while its status offers that; none while nothing works.
}>();

const emit = defineEmits<{ replied: []; cancelReply: [] }>();

const drafts = useMessageDrafts();
const body = ref("");
const field = ref<InstanceType<typeof Textarea> | null>(null);
const textarea = computed(() => field.value?.element ?? null);
const hasText = computed(() => body.value.trim() !== "");
// The files attached to the message being written, sent with it; they are not kept with the draft.
const files = ref<File[]>([]);
const isSaveRequested = ref(false);
watch(
    () => props.editorWorkingVersion,
    () => (isSaveRequested.value = false),
);
const picker = useTemplateRef<InstanceType<typeof FilePicker>>("picker");
// The field names whom the message goes to, as the design's composer does: Message Ada, or the whole chat.
const placeholder = computed(() => `Message ${props.addresseeName ?? "everyone in this chat"}`);
useComposerHeight(textarea, body);
// Why the last send from this composer was refused, such as an agent that needs a driver before it can start.
const sendRefusal = computed(() => useConversationIntents(props.draftKey).lastRefusal.value);

// The stored draft is read in the browser only, after the server-rendered page has been taken over; the composer is
// mounted only once its conversation is revealed. A denial or sign-out empties it, which removes the stored draft.
onMounted(() => (body.value = drafts.read(props.draftKey)));
onBeforeUnmount(onPurge(() => (body.value = "")));

watch(
    () => props.draftKey,
    (key) => (body.value = drafts.read(key)),
);
watch(body, (text) => drafts.write(props.draftKey, text));
// A refused send put back into the draft shows in the field.
watch(
    () => drafts.read(props.draftKey),
    (text) => {
        if (text !== body.value) {
            body.value = text;
        }
    },
);

/**
 * Sends the draft through the conversation's owner: the text clears and a Sending bubble shows at once, and the
 * owner settles it; a reply names the number of the message it answers.
 */
function submit(): void {
    if (!hasText.value) {
        return;
    }

    const owner = useConversationIntents(props.draftKey);
    const draft = {
        draftKey: props.draftKey,
        text: body.value,
        agent: props.agent,
        expectedSessionId: props.sessionId,
        inboxId: props.inboxId,
        attachments: files.value,
        editorSaveVersion: isSaveRequested.value ? props.editorWorkingVersion : undefined,
    };
    const replyingTo = props.replyingTo;
    const intent = replyingTo === null ? owner.beginSend(draft) : owner.beginReply(draft, replyingTo);
    body.value = drafts.read(props.draftKey);
    files.value = [];
    isSaveRequested.value = false;

    if (replyingTo !== null) {
        emit("replied");
    }

    owner.submit(intent, props.conversationProp);
}

function pickFiles(): void {
    picker.value?.open();
}

function addPicked(selected: File[]): void {
    files.value = [...files.value, ...selected];
}

function removeFile(index: number): void {
    files.value = files.value.filter((_, position) => position !== index);
}

function sendOnEnter(event: KeyboardEvent): void {
    if (event.shiftKey || event.isComposing) {
        return;
    }

    event.preventDefault();
    submit();
}

function focusTextarea(event: MouseEvent): void {
    const target = event.target;
    if (!(target instanceof Element) || target.closest("button")) {
        return;
    }

    field.value?.focus();
}
</script>

<template>
    <form
        aria-label="Composer"
        class="mb-3.5 flex flex-col rounded-composer border border-border-3 bg-bg pt-2.5 pr-2.5 pb-2 pl-3"
        @click="focusTextarea"
        @submit.prevent="submit"
    >
        <template v-if="replyingTo">
            <p class="mb-1.5 flex items-center gap-1.5 text-small text-text-3">
                <Icon name="reply" :size="14" />
                <span class="min-w-0 flex-1 truncate">Replying to “{{ replyingTo.body.slice(0, 80) }}”</span>
                <IconButton icon="close" label="Stop replying" size="sm" @click="emit('cancelReply')" />
            </p>
        </template>
        <template v-if="editorWorkingVersion !== undefined">
            <label class="flex items-center gap-2">
                <Input choice="checkbox" :checked="isSaveRequested" @change="isSaveRequested = !isSaveRequested" />
                Allow one revision save for working version {{ editorWorkingVersion }}
            </label>
        </template>
        <Textarea
            ref="field"
            v-model="body"
            bare
            text="body"
            name="body"
            :rows="1"
            :placeholder="placeholder"
            :aria-label="placeholder"
            class="block w-full border-0 p-0.5 transition-[height] duration-160"
            @keydown.enter="sendOnEnter"
        />
        <template v-if="files.length > 0">
            <ul aria-label="Attached files" class="mt-2 flex flex-wrap gap-1.5" data-attached-files>
                <template v-for="(file, index) in files" :key="`${file.name}-${index}`">
                    <li
                        class="flex items-center gap-1 rounded-md border border-border-3 py-0.5 pr-0.5 pl-2 text-small text-text-3"
                    >
                        <Icon name="attach" :size="12" />
                        <span class="max-w-48 truncate">{{ file.name }}</span>
                        <IconButton icon="close" :label="`Remove ${file.name}`" size="sm" @click="removeFile(index)" />
                    </li>
                </template>
            </ul>
        </template>
        <div class="mt-2 flex items-center gap-1.5">
            <IconButton icon="attach" label="Attach files" size="sm" data-attach-files @click.stop="pickFiles" />
            <FilePicker ref="picker" multiple data-attach-picker @chosen="addPicked" />
            <span class="flex-1"></span>
            <template v-if="sendRefusal">
                <span role="alert" class="text-small text-danger" data-send-refusal>Not sent: {{ sendRefusal }}</span>
            </template>
            <Button type="submit" size="small" variant="quiet-to-primary" :filled="hasText">
                <Icon name="arrow" :size="14" />
                Send
            </Button>
        </div>
    </form>
</template>
