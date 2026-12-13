<script setup lang="ts">
import { InfiniteScroll, router, useForm } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useChatEntries } from "../../composables/useChatEntries";
import ChatAgentBar from "../display/ChatAgentBar.vue";
import ChatComposer from "../form/ChatComposer.vue";
import ChatMarkDialog from "../dialog/ChatMarkDialog.vue";
import ChatMarkGroup from "../list/ChatMarkGroup.vue";
import ChatMarkLine from "../list/ChatMarkLine.vue";
import ChatMessage from "../list/ChatMessage.vue";
import ChatPendingMessage from "../list/ChatPendingMessage.vue";
import RecordCard from "@components/display/RecordCard.vue";
import FieldNote from "@components/form/FieldNote.vue";
import { read as readChat } from "@generated/routes/chats";
import { reactions as reactToMessage, store as writeChatMessage } from "@generated/routes/chats/messages";
import type { ChatEntryData, ChatReplyData, ChatShowPage } from "@generated/types/chat";

/**
 * The conversation of one chat: its messages and marks in order, following the newest, with the box to write in it and
 * the agent's line under that. It fills the page or the panel that holds it, and knows nothing of either.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<
    Required<Pick<ChatShowPage, "conversation" | "entries">> &
        Partial<Pick<ChatShowPage, "newestEntries" | "agentBar" | "agentActivity">>
>();

const { entries: shownEntries, generation } = useChatEntries(props);

const form = useForm({ body: "", repliesToMessageId: null as string | null, files: [] as File[] });
const replyingTo = ref<ChatReplyData | null>(null);

// How far from the edge the next page is read, in pixels, so it is there before the reader is.
const SCROLL_BUFFER = 600;

// The start of a message the line above the composer shows.
const REPLY_TEXT_LENGTH = 140;

// The mark whose dialog is open, if any.
const openMark = ref<ChatEntryData | null>(null);

// The agent menu's Recent activity and Terminal open their panel's page beside the chat.
function openPanelOf(key: string): void {
    const panel = props.conversation.panels.find((candidate) => candidate.key === key);

    if (panel !== undefined) router.visit(panel.href, { preserveScroll: true, preserveState: true });
}

// The text of the message on its way, shown as pending until the chat holds it.
const pendingText = ref<string | null>(null);

// The composer empties as the message leaves, since a live reload of the chat can end the send's own visit before
// it reports back; a refused send puts the text, the files and the reply back.
function writeMessage(): void {
    const sent = { body: form.body, files: form.files, replyTo: replyingTo.value };
    form.repliesToMessageId = sent.replyTo?.id ?? null;
    pendingText.value = sent.body;
    form.submit(writeChatMessage(props.conversation.key), {
        preserveScroll: true,
        onError: () => {
            form.body = sent.body;
            form.files = sent.files;
            replyingTo.value = sent.replyTo;
        },
        onFinish: () => {
            pendingText.value = null;
        },
    });
    form.body = "";
    form.files = [];
    replyingTo.value = null;
}

// Stopping asks nothing: what the agent did stays, and the next message goes on from there.
function stopTurn(): void {
    const bar = props.agentBar;

    if (!bar?.stop) return;

    const stopping = { ...bar, stop: { ...bar.stop, isRequested: true } };
    router
        .optimistic(() => ({ agentBar: stopping }))
        .post(bar.stop.url, {}, { preserveScroll: true, preserveState: true });
}

function react(entry: ChatEntryData, reaction: string): void {
    const address = reactToMessage({ inbox: props.conversation.key, message: entry.id });
    const options = { preserveScroll: true, preserveState: true, preserveUrl: true, only: ["entries"] };
    router.post(address.url, { reaction }, options);
}

// What stands around an entry is read again where the reader is, also far from the newest.
function readAgain(entry: ChatEntryData): void {
    router.reload({ only: ["entries"], data: { entries: `around:${entry.position}` }, preserveUrl: true });
}

function replyTo(entry: ChatEntryData): void {
    replyingTo.value = { id: entry.id, authorName: entry.author.name, text: entry.text.slice(0, REPLY_TEXT_LENGTH) };
}

// A quote goes into the composer as Markdown quote lines, after what is written there.
function quote(entry: ChatEntryData): void {
    const quoted = entry.text
        .split("\n")
        .map((line) => `> ${line}`)
        .join("\n");
    form.body = form.body === "" ? `${quoted}\n\n` : `${form.body}\n\n${quoted}\n\n`;
}

// A message that follows another message of the same author drops its head and sits closer, as one run; marks of
// one kind that follow each other fold into one turn.
const turns = computed(() => {
    const folded: { entry: ChatEntryData; marks: ChatEntryData[]; continuesRun: boolean; showsReplyTo: boolean }[] = [];

    shownEntries.value.forEach((entry, index) => {
        const last = folded.at(-1);

        if (last !== undefined && isSameTypeMark(last.entry, entry)) {
            last.marks.push(entry);

            return;
        }

        folded.push({
            entry,
            marks: [entry],
            continuesRun: isSameAuthorMessage(shownEntries.value[index - 1], entry),
            showsReplyTo: !isReplyToPreviousMessage(index, entry),
        });
    });

    return folded;
});

// Two marks are of one kind when they say the same with the same icon.
function isSameTypeMark(previous: ChatEntryData, entry: ChatEntryData): boolean {
    return (
        previous.type === "mark" &&
        entry.type === "mark" &&
        previous.text === entry.text &&
        previous.icon === entry.icon
    );
}

function isSameAuthorMessage(previous: ChatEntryData | undefined, entry: ChatEntryData): boolean {
    return (
        previous !== undefined &&
        previous.type === "message" &&
        entry.type === "message" &&
        previous.actorId === entry.actorId
    );
}

// A reply to the message just before it, marks between them aside, needs no line saying what it answers.
function isReplyToPreviousMessage(index: number, entry: ChatEntryData): boolean {
    const previous = shownEntries.value.slice(0, index).filter((candidate) => candidate.type === "message");

    return entry.replyTo !== null && previous.at(-1)?.id === entry.replyTo.id;
}

function isContinuedAt(index: number): boolean {
    return turns.value[index + 1]?.continuesRun === true;
}

const newestMessageId = computed(() => shownEntries.value.findLast((entry) => entry.type === "message")?.id);

// Showing the chat reads its messages, so its tab's unread count clears as each new one arrives.
function markRead(): void {
    router.visit(readChat(props.conversation.key), { preserveScroll: true, preserveState: true, only: ["layout"] });
}

const messageLog = useTemplateRef<HTMLElement>("messageLog");
const newestEntryId = computed(() => shownEntries.value.at(-1)?.id);
// New messages keep the conversation at its end, unless the reader scrolled up to read back.
useFollowBottom(messageLog, () => newestEntryId.value);

// Opening a chat lands at once on the first message not read yet, or at the end when every message is read.
async function openAtFirstUnread(): Promise<void> {
    await nextTick();
    const firstUnreadKey = props.conversation.firstUnreadKey;
    const firstUnread = firstUnreadKey === null ? null : document.getElementById(`message-${firstUnreadKey}`);

    if (firstUnread !== null) {
        messageLog.value?.scrollTo({ top: firstUnread.offsetTop, behavior: "instant" });

        return;
    }

    messageLog.value?.scrollTo({ top: messageLog.value.scrollHeight, behavior: "instant" });
}

const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");

// The first unread message shows before the chat counts as read.
async function openChat(): Promise<void> {
    await openAtFirstUnread();
    markRead();
}

onMounted(openChat);
watch(() => props.conversation.key, openChat);
// A page that took the place of the others, such as after writing from far back, shows its end.
watch(generation, openAtFirstUnread);
// Switching to another chat's tab hands the keyboard to its composer.
watch(
    () => props.conversation.key,
    () => composer.value?.focus(),
);

watch(newestMessageId, (id) => {
    if (id !== undefined) markRead();
});
</script>

<template>
    <div class="@container flex h-full min-h-0 flex-1 flex-col gap-2 px-[clamp(12px,4%,24px)]" data-chat-conversation>
        <div
            ref="messageLog"
            class="chat-scroll relative min-h-0 flex-1 overflow-y-auto"
            role="log"
            aria-live="off"
            :aria-label="conversation.title"
        >
            <InfiniteScroll
                :key="`${conversation.key}:${generation}`"
                data="entries"
                preserve-url
                :buffer="SCROLL_BUFFER"
                class="flex flex-col pt-[22px] pb-[18px]"
                :class="{ 'min-h-full': shownEntries.length === 0 }"
                data-chat-entries
            >
                <template v-if="shownEntries.length === 0">
                    <div class="m-auto flex flex-col items-center gap-1 text-center">
                        <p class="text-empty text-text-2">{{ conversation.emptyText }}</p>
                    </div>
                </template>
                <template v-for="(turn, index) in turns" :key="turn.entry.id">
                    <div class="flex flex-col gap-2" :class="isContinuedAt(index) ? 'mb-2' : 'mb-6'" data-turn>
                        <template v-if="turn.entry.card !== null">
                            <RecordCard :card="turn.entry.card" @changed="readAgain(turn.entry)" />
                        </template>
                        <template v-else-if="turn.entry.type === 'mark' && turn.marks.length > 1">
                            <ChatMarkGroup :marks="turn.marks" @open="openMark = $event" />
                        </template>
                        <template v-else-if="turn.entry.type === 'mark'">
                            <ChatMarkLine :mark="turn.entry" @open="openMark = turn.entry" />
                        </template>
                        <template v-else-if="turn.entry.isByViewer">
                            <div class="group/own relative flex max-w-[78%] flex-col items-end gap-[3px] self-end">
                                <ChatMessage
                                    :message="turn.entry"
                                    :continues-run="false"
                                    :shows-reply-to="turn.showsReplyTo"
                                    @reply="replyTo(turn.entry)"
                                    @quote="quote(turn.entry)"
                                    :reaction-choices="conversation.reactions"
                                    @react="react(turn.entry, $event)"
                                />
                            </div>
                        </template>
                        <template v-else>
                            <ChatMessage
                                :message="turn.entry"
                                :continues-run="turn.continuesRun"
                                :shows-reply-to="turn.showsReplyTo"
                                @reply="replyTo(turn.entry)"
                                :reaction-choices="conversation.reactions"
                                @quote="quote(turn.entry)"
                                @react="react(turn.entry, $event)"
                            />
                        </template>
                    </div>
                </template>
                <template v-if="pendingText !== null">
                    <ChatPendingMessage :text="pendingText" />
                </template>
            </InfiniteScroll>
        </div>
        <!-- The composer and the agent bar under it, with the same small gap between them as below the bar. -->
        <div class="flex flex-col gap-1.5" :class="agentBar ? 'pb-1.5' : 'pb-3.5'" data-chat-footer>
            <template v-if="form.errors.body">
                <FieldNote tone="error" data-chat-send-refused>{{ form.errors.body }}</FieldNote>
            </template>
            <ChatComposer
                ref="composer"
                v-model="form.body"
                v-model:files="form.files"
                :placeholder="conversation.composerPlaceholder"
                :send-label="conversation.sendLabel"
                :is-sending="form.processing"
                :reply-to="replyingTo"
                :stop="agentBar?.stop ?? null"
                @send="writeMessage"
                @cancel-reply="replyingTo = null"
                @stop="stopTurn"
            />
            <template v-if="agentBar">
                <ChatAgentBar
                    :bar="agentBar"
                    :activity="agentActivity"
                    :panels="conversation.panels"
                    @panel="openPanelOf"
                />
            </template>
        </div>
    </div>
    <template v-if="openMark !== null">
        <ChatMarkDialog
            :mark="openMark"
            :when-label="conversation.markWhenLabel"
            :segments-label="conversation.markSegmentsLabel"
            @close="openMark = null"
        />
    </template>
</template>
