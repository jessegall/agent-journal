<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import ChatAgentBar from "../../components/display/ChatAgentBar.vue";
import ChatComposer from "../../components/form/ChatComposer.vue";
import ChatActivityList from "../../components/list/ChatActivityList.vue";
import ChatMarkDialog from "../../components/dialog/ChatMarkDialog.vue";
import ChatFileEditList from "../../components/list/ChatFileEditList.vue";
import ChatMarkGroup from "../../components/list/ChatMarkGroup.vue";
import ChatMarkLine from "../../components/list/ChatMarkLine.vue";
import ChatMessage from "../../components/list/ChatMessage.vue";
import ChatPendingMessage from "../../components/list/ChatPendingMessage.vue";
import ChatQuestionCard from "../../components/list/ChatQuestionCard.vue";
import FieldError from "@components/form/FieldError.vue";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import { read as readChat } from "@generated/routes/chats";
import { reactions as reactToMessage, store as writeChatMessage } from "@generated/routes/chats/messages";
import type { ChatEntryData, ChatPanelData, ChatReplyData, ChatShowPage } from "@generated/types/chat";

/**
 * One chat: the tabs of the viewer's chats, its messages and marks in order with a box to write in it, and the tools or
 * subagents its agent used in a panel beside it.
 */
const props = defineProps<
    Required<Pick<ChatShowPage, "layout" | "entries">> &
        Partial<Pick<ChatShowPage, "activity" | "subagents" | "terminal" | "edits" | "agentBar" | "agentActivity">>
>();

const form = useForm({ body: "", repliesToMessageId: null as string | null, files: [] as File[] });
const replyingTo = ref<ChatReplyData | null>(null);

// The start of a message the line above the composer shows.
const REPLY_TEXT_LENGTH = 140;
const openPanel = ref<ChatPanelData | null>(null);

// The mark whose dialog is open, if any.
const openMark = ref<ChatEntryData | null>(null);

// The agent menu's Recent activity and Terminal open their panel beside the chat.
function openPanelOf(property: string): void {
    openPanel.value = props.layout.panels.find((panel) => panel.property === property) ?? null;
}

// The text of the message on its way, shown as pending until the chat holds it.
const pendingText = ref<string | null>(null);

// The composer empties as the message leaves, since a live reload of the chat can end the send's own visit before
// it reports back; a refused send puts the text, the files and the reply back.
function writeMessage(): void {
    const sent = { body: form.body, files: form.files, replyTo: replyingTo.value };
    form.repliesToMessageId = sent.replyTo?.id ?? null;
    pendingText.value = sent.body;
    form.submit(writeChatMessage(props.layout.currentKey), {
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

function react(entry: ChatEntryData, reaction: string): void {
    const address = reactToMessage({ inbox: props.layout.currentKey, message: entry.id });
    router.post(address.url, { reaction }, { preserveScroll: true, preserveState: true });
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

    props.entries.forEach((entry, index) => {
        const last = folded.at(-1);

        if (last !== undefined && isSameTypeMark(last.entry, entry)) {
            last.marks.push(entry);

            return;
        }

        folded.push({
            entry,
            marks: [entry],
            continuesRun: isSameAuthorMessage(props.entries[index - 1], entry),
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
    const previous = props.entries.slice(0, index).filter((candidate) => candidate.type === "message");

    return entry.replyTo !== null && previous.at(-1)?.id === entry.replyTo.id;
}

function isContinuedAt(index: number): boolean {
    return turns.value[index + 1]?.continuesRun === true;
}

function readPanel(): void {
    if (openPanel.value === null) return;

    router.reload({ only: [openPanel.value.property], preserveErrors: true });
}

function linesOf(panel: ChatPanelData): ChatShowPage["activity"] | undefined {
    const linesByPanel: Record<string, ChatShowPage["activity"] | undefined> = {
        activity: props.activity,
        subagents: props.subagents,
        terminal: props.terminal,
    };

    return linesByPanel[panel.property];
}

// Showing the chat reads its messages, so its tab's unread count clears as new ones arrive.
function markRead(): void {
    router.visit(readChat(props.layout.currentKey), { preserveScroll: true, preserveState: true, only: ["layout"] });
}

const conversation = useTemplateRef<HTMLElement>("conversation");
// New messages keep the conversation at its end, unless the reader scrolled up to read back.
useFollowBottom(conversation, () => props.entries.length);

// Opening a chat lands at once on the first message not read yet, or at the end when every message is read.
async function openAtFirstUnread(): Promise<void> {
    await nextTick();
    const firstUnreadKey = props.layout.firstUnreadKey;
    const firstUnread = firstUnreadKey === null ? null : document.getElementById(`message-${firstUnreadKey}`);

    if (firstUnread !== null) {
        firstUnread.scrollIntoView({ block: "start", behavior: "instant" });

        return;
    }

    conversation.value?.scrollTo({ top: conversation.value.scrollHeight, behavior: "instant" });
}

const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");

onMounted(openAtFirstUnread);
watch(() => props.layout.currentKey, openAtFirstUnread);
// Switching to another chat's tab hands the keyboard to its composer.
watch(
    () => props.layout.currentKey,
    () => composer.value?.focus(),
);

// The panel shows what the agent did, so it reads again each time the conversation changes while it is open.
watch(openPanel, readPanel);
watch(() => props.entries, readPanel);
watch(() => props.entries, markRead, { immediate: true });
</script>

<template>
    <ChatPageLayout v-model:panel="openPanel" :layout="layout">
        <div class="@container flex h-full min-h-0 flex-col gap-2 px-[clamp(16px,4%,24px)]">
            <div
                ref="conversation"
                class="chat-scroll relative min-h-0 flex-1 overflow-y-auto"
                role="log"
                aria-live="off"
                :aria-label="layout.title"
            >
                <div
                    class="flex flex-col pt-[22px] pb-[18px]"
                    :class="{ 'min-h-full': entries.length === 0 }"
                    data-chat-entries
                >
                    <template v-if="entries.length === 0">
                        <div class="m-auto flex flex-col items-center gap-1 text-center">
                            <p class="text-empty text-text-2">{{ layout.emptyText }}</p>
                        </div>
                    </template>
                    <template v-for="(turn, index) in turns" :key="turn.entry.id">
                        <div class="flex flex-col gap-2" :class="isContinuedAt(index) ? 'mb-2' : 'mb-6'" data-turn>
                            <template v-if="turn.entry.type === 'question' && turn.entry.question !== null">
                                <ChatQuestionCard :question="turn.entry.question" />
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
                                        :reaction-choices="layout.reactions"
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
                                    :reaction-choices="layout.reactions"
                                    @quote="quote(turn.entry)"
                                    @react="react(turn.entry, $event)"
                                />
                            </template>
                        </div>
                    </template>
                    <template v-if="pendingText !== null">
                        <ChatPendingMessage :text="pendingText" />
                    </template>
                </div>
            </div>
            <!-- The composer and the agent bar under it, with the same small gap between them as below the bar. -->
            <div class="flex flex-col gap-1.5" :class="agentBar ? 'pb-1.5' : 'pb-3.5'" data-chat-footer>
                <ChatComposer
                    ref="composer"
                    v-model="form.body"
                    v-model:files="form.files"
                    :placeholder="layout.composerPlaceholder"
                    :send-label="layout.sendLabel"
                    :is-sending="form.processing"
                    :reply-to="replyingTo"
                    @send="writeMessage"
                    @cancel-reply="replyingTo = null"
                />
                <template v-if="form.errors.body">
                    <FieldError data-chat-send-refused>{{ form.errors.body }}</FieldError>
                </template>
                <template v-if="agentBar">
                    <ChatAgentBar
                        :bar="agentBar"
                        :activity="agentActivity"
                        @activity="openPanelOf('activity')"
                        @terminal="openPanelOf('terminal')"
                    />
                </template>
            </div>
        </div>
        <template v-if="openMark !== null">
            <ChatMarkDialog :mark="openMark" :when-label="layout.markWhenLabel"
                :segments-label="layout.markSegmentsLabel"
                @close="openMark = null" />
        </template>
        <template #panel="{ panel }">
            <template v-if="panel.property === 'edits'">
                <ChatFileEditList
                    :edits="edits"
                    :empty-text="panel.emptyText"
                    :empty-line="panel.emptyLine"
                    :empty-icon="panel.icon"
                />
            </template>
            <template v-else>
                <ChatActivityList
                    :lines="linesOf(panel)"
                    :empty-text="panel.emptyText"
                    :empty-line="panel.emptyLine"
                    :empty-icon="panel.icon"
                    :input-label="layout.inputLabel"
                    :output-label="layout.outputLabel"
                    :no-output-text="layout.noOutputText"
                />
            </template>
        </template>
    </ChatPageLayout>
</template>
