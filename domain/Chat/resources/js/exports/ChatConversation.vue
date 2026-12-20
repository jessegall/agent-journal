<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from "vue";
import PageScroll from "@components/list/PageScroll.vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useGlidingTurns } from "../composables/useGlidingTurns";
import { useReplySpace } from "../composables/useReplySpace";
import { useAgentText } from "../composables/useAgentText";
import { useChatEntries } from "../composables/useChatEntries";
import ChatAgentText from "../components/display/ChatAgentText.vue";
import ChatAgentLine from "../components/layout/ChatAgentLine.vue";
import ChatDock from "../components/dock/ChatDock.vue";
import ChatComposer from "../components/form/ChatComposer.vue";
import ChatRefusedMessage from "../components/form/ChatRefusedMessage.vue";
import ChatMarkDialog from "../components/dialog/ChatMarkDialog.vue";
import ChatPendingMessage from "../components/list/ChatPendingMessage.vue";
import ChatTurn from "../components/conversation/ChatTurn.vue";
import ChatDivider from "../components/conversation/ChatDivider.vue";
import { timeLineOf } from "../components/conversation/chatTimes";
import { open as openedChat } from "@generated/routes/chats";
import { addReaction, removeReaction, store as writeChatMessage } from "@generated/routes/chats/messages";
import type { ChatEntryData, ChatReplyData, ChatShowPage } from "@generated/types/chat";

/**
 * The conversation of one chat in any page or panel: its messages and marks in order, following the newest, with the
 * composer and the agent's line under them. A message that was not sent returns to the composer when that is still
 * untouched, and waits beside it otherwise.
 */

// ----------[ Types ]----------

type SentMessage = {
    body: string;
    files: File[];
    replyTo: ChatReplyData | null;
};

type MessageValues = {
    body: string;
    files: File[];
    repliesToMessageId: string | null;
};

type RefusedMessage = {
    sent: SentMessage;
    reason: string | null;
};

type Turn = {
    entry: ChatEntryData;
    marks: ChatEntryData[];
    continuesRun: boolean;
    showsReplyTo: boolean;
    showsName: boolean;
    timeLine: string | null;
};

// ----------[ Setup ]----------

const props = defineProps<
    Required<Pick<ChatShowPage, "conversation" | "entries">> &
        Partial<
            Pick<
                ChatShowPage,
                "newestEntries" | "agentBar" | "agentMenu" | "agentActivity" | "agentText" | "dock" | "markDialog"
            >
        >
>();

defineOptions({
    inheritAttrs: false,
});

const SCROLL_BUFFER = 600;
const REPLY_TEXT_LENGTH = 140;

// ----------[ State ]----------

const replyingTo = ref<ChatReplyData | null>(null);
const selectedMarkId = ref<string | null>(null);
const revision = ref(0);
const pendingText = ref<string | null>(null);
const refused = ref<RefusedMessage | null>(null);
const hasSent = ref(false);
const messageLog = useTemplateRef<HTMLElement>("messageLog");
const replySpace = useTemplateRef<HTMLElement>("replySpace");
const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");

const form = useForm({
    body: "",
    repliesToMessageId: null as string | null,
    files: [] as File[],
});

// ----------[ Composables ]----------

const { entries: shownEntries, generation, arrivedIds } = useChatEntries(props);
const { thought, reply, writtenIds } = useAgentText(props, newestOthersIdOf);
const { followAgain } = useFollowBottom(messageLog, shownTextOf);
const { placeBefore } = useGlidingTurns(messageLog, shownTextOf);

// ----------[ Computed ]----------

const turns = computed(() => {
    const folded: Turn[] = [];
    const now = new Date();
    let previous: ChatEntryData | undefined;
    let previousMessage: ChatEntryData | undefined;
    let previousSpeaker: ChatEntryData | undefined;

    for (const entry of shownEntries.value) {
        const last = folded.at(-1);

        if (last !== undefined && isStepAfter(last.entry, entry)) {
            last.marks.push(entry);
        } else {
            const timeLine = timeLineOf(entry.at, previous?.at, now);

            folded.push({
                entry,
                marks: [entry],
                continuesRun: timeLine === null && isSameAuthorMessage(previous, entry),
                showsReplyTo: !isReplyTo(previousMessage, entry),
                showsName: isNewSpeaker(previousSpeaker, entry),
                timeLine,
            });
        }

        previous = entry;
        if (entry.type === "message") previousMessage = entry;
        if (isOthersMessage(entry)) previousSpeaker = entry;
    }

    return folded;
});

const pendingTimeLine = computed(() => {
    if (pendingText.value === null) return null;

    const sentAt = new Date().toISOString();

    return timeLineOf(sentAt, shownEntries.value.at(-1)?.at, new Date());
});

const isBlank = computed(() => shownEntries.value.length === 0 && pendingText.value === null && refused.value === null);
const newestViewerMessageId = computed(() => shownEntries.value.findLast((entry) => entry.isByViewer)?.id);
const newestMessageId = computed(() => shownEntries.value.findLast(({ type }) => type === "message")?.id);
const selectedMark = computed(() => shownEntries.value.find((entry) => entry.id === selectedMarkId.value) ?? null);

// ----------[ Watchers ]----------

watch(() => props.conversation.key, openChat);
watch(() => props.conversation.key, forgetSelectedMark);
watch(() => props.newestEntries, moveRevisionOn);
watch(() => props.dock, moveRevisionOn);
watch(generation, openAtFirstUnread);

watch(
    () => props.conversation.key,
    () => composer.value?.focus(),
);

watch(newestViewerMessageId, forgetPendingText);

// ----------[ Lifecycle ]----------

useReplySpace(messageLog, replySpace, sentTurnOf, shownTextOf);
onMounted(openChat);

// ----------[ Methods ]----------

function newestEntryIdOf(): string | undefined {
    return shownEntries.value.at(-1)?.id;
}

function shownTextOf(): string {
    return [
        newestEntryIdOf(),
        pendingText.value,
        thought.value,
        reply.value.map(({ html, code }) => html ?? code?.code),
    ].join();
}

function sentTurnOf(): HTMLElement | null {
    if (!hasSent.value || messageLog.value === null) return null;

    const pending = messageLog.value.querySelector<HTMLElement>("[data-turn-pending]");
    const sent = messageLog.value.querySelector(`[id="message-${newestViewerMessageId.value}"]`);

    return pending ?? sent?.closest<HTMLElement>("[data-turn]") ?? null;
}

function newestOthersIdOf(): string | undefined {
    return shownEntries.value.findLast(isOthersMessage)?.id;
}

function writeMessage(): void {
    const sent: SentMessage = { body: form.body, files: form.files, replyTo: replyingTo.value };

    hasSent.value = true;
    sendMessage(sent);
    form.body = "";
    form.files = [];
    replyingTo.value = null;
    void followAgain();
}

function sendAgain(): void {
    const message = refused.value;

    if (message === null) return;

    refused.value = null;
    sendMessage(message.sent);
}

function sendMessage(sent: SentMessage): void {
    let isSettled = false;
    pendingText.value = sent.body;
    form.transform(() => valuesOf(sent)).submit(writeChatMessage(props.conversation.key), {
        preserveScroll: true,
        onSuccess: () => {
            isSettled = true;
        },
        onError: (errors: Record<string, string>) => {
            isSettled = true;
            refuse(sent, Object.values(errors)[0] ?? null);
        },
        onFinish: () => {
            if (!isSettled) refuse(sent, null);
        },
    });
}

function valuesOf(sent: SentMessage): MessageValues {
    return { body: sent.body, files: sent.files, repliesToMessageId: sent.replyTo?.id ?? null };
}

function refuse(sent: SentMessage, reason: string | null): void {
    pendingText.value = null;
    refused.value = { sent, reason };
}

function forgetPendingText(): void {
    pendingText.value = null;
}

function putBackRefused(): void {
    const message = refused.value?.sent;

    if (message === undefined) return;

    form.body = form.body === "" ? message.body : `${form.body}\n\n${message.body}`;
    form.files = [...form.files, ...message.files];
    replyingTo.value = replyingTo.value ?? message.replyTo;
    refused.value = null;
    void nextTick(() => composer.value?.focus());
}

function stopTurn(): void {
    const bar = props.agentBar;

    if (!bar?.stop) return;

    const stopping = { ...bar, stop: { ...bar.stop, isRequested: true } };
    useForm({})
        .optimistic(() => ({ agentBar: stopping }))
        .post(bar.stop.url, { preserveScroll: true, preserveState: true });
}

function react(entry: ChatEntryData, reaction: string): void {
    const message = { inbox: props.conversation.key, message: entry.id };
    const isGiven = entry.reactions.some((given) => given.reaction === reaction && given.isViewers);
    const options = { preserveScroll: true, preserveState: true, preserveUrl: true, only: ["entries"] };
    useForm({ reaction }).submit(isGiven ? removeReaction(message) : addReaction(message), options);
}

function readAgain(entry: ChatEntryData): void {
    router.reload({
        only: ["entries"],
        data: { entries: `around:${entry.position}` },
        preserveUrl: true,
        preserveErrors: true,
    });
}

function replyTo(entry: ChatEntryData): void {
    replyingTo.value = { id: entry.id, authorName: entry.author.name, text: entry.text.slice(0, REPLY_TEXT_LENGTH) };
    void nextTick(() => composer.value?.focus());
}

function quote(entry: ChatEntryData): void {
    const quoted = entry.text
        .split("\n")
        .map((line) => `> ${line}`)
        .join("\n");
    form.body = form.body === "" ? `${quoted}\n\n` : `${form.body}\n\n${quoted}\n\n`;
    void nextTick(() => composer.value?.focus());
}

function isStepAfter(previous: ChatEntryData, entry: ChatEntryData): boolean {
    return previous.type === "mark" && entry.type === "mark" && !previous.isBoundary && !entry.isBoundary;
}

function isOthersMessage(entry: ChatEntryData): boolean {
    return entry.type === "message" && !entry.isByViewer;
}

function isNewSpeaker(previousSpeaker: ChatEntryData | undefined, entry: ChatEntryData): boolean {
    return isOthersMessage(entry) && previousSpeaker !== undefined && previousSpeaker.actorId !== entry.actorId;
}

function forgetSelectedMark(): void {
    selectedMarkId.value = null;
}

function moveRevisionOn(): void {
    revision.value++;
}

function isSameAuthorMessage(previous: ChatEntryData | undefined, entry: ChatEntryData): boolean {
    return (
        previous !== undefined &&
        previous.type === "message" &&
        entry.type === "message" &&
        previous.actorId === entry.actorId
    );
}

function isReplyTo(previousMessage: ChatEntryData | undefined, entry: ChatEntryData): boolean {
    return entry.replyTo !== null && previousMessage?.id === entry.replyTo.id;
}

function landsAnew(id: string): boolean {
    return arrivedIds.value.has(id) && !writtenIds.value.has(id);
}

function leaveInPlace(line: Element): void {
    if (!(line instanceof HTMLElement)) return;

    const isWrittenOut = line.querySelector("[data-chat-reply]") !== null;

    line.hidden = isWrittenOut;
    line.style.top = `${placeBefore(line)}px`;
}

function spaceBelow(index: number): string {
    if (turns.value[index]?.entry.type !== "message") return "mb-6";

    return turns.value[index + 1]?.continuesRun === true ? "mb-0" : "mb-2";
}

async function openAtFirstUnread(): Promise<void> {
    await nextTick();
    const firstUnreadKey = props.entries.firstUnreadKey;
    const firstUnread = firstUnreadKey === null ? null : document.getElementById(`message-${firstUnreadKey}`);

    if (firstUnread !== null) {
        messageLog.value?.scrollTo({ top: firstUnread.offsetTop, behavior: "instant" });

        return;
    }

    messageLog.value?.scrollTo({ top: messageLog.value.scrollHeight, behavior: "instant" });
}

async function openChat(): Promise<void> {
    hasSent.value = false;
    await openAtFirstUnread();
    useForm({}).post(openedChat(props.conversation.key).url, {
        async: true,
        preserveScroll: true,
        preserveState: true,
        only: ["layout"],
    });
}
</script>

<template>
    <div
        class="@container relative flex h-full min-h-0 flex-1 flex-col gap-2 px-[clamp(12px,4%,24px)]"
        data-chat-conversation
    >
        <div
            ref="messageLog"
            class="chat-scroll relative min-h-0 flex-1 overflow-y-auto"
            role="log"
            aria-live="off"
            :aria-label="conversation.title"
        >
            <PageScroll
                :key="`${conversation.key}:${generation}`"
                data="entries"
                :buffer="SCROLL_BUFFER"
                class="flex flex-col pt-[22px] pb-[18px]"
                :class="{ 'min-h-full': isBlank }"
                data-chat-entries
            >
                <template v-if="isBlank">
                    <div class="m-auto flex flex-col items-center gap-1 text-center">
                        <p class="text-empty text-text-2">{{ conversation.emptyText }}</p>
                    </div>
                </template>
                <template v-for="(turn, index) in turns" :key="turn.entry.id">
                    <template v-if="turn.timeLine">
                        <ChatDivider class="mb-6" :text="turn.timeLine" data-chat-time-line />
                    </template>
                    <div
                        class="flex flex-col gap-2"
                        :class="[spaceBelow(index), { 'chat-message-land': landsAnew(turn.entry.id) }]"
                        data-turn
                    >
                        <ChatTurn
                            v-model:open-mark="selectedMarkId"
                            :turn="turn"
                            :conversation="conversation"
                            :is-newest="turn.entry.id === newestMessageId"
                            @read-again="readAgain"
                            @reply-to="replyTo"
                            @quote="quote"
                            @react="react"
                        />
                    </div>
                </template>
                <template v-if="pendingText">
                    <template v-if="pendingTimeLine">
                        <ChatDivider class="mb-6" :text="pendingTimeLine" data-chat-time-line />
                    </template>
                    <div class="mb-9 flex flex-col" data-turn-pending>
                        <ChatPendingMessage :text="pendingText" :is-first="shownEntries.length === 0" />
                    </div>
                </template>
                <Transition name="turn-writing" @before-leave="leaveInPlace">
                    <template v-if="thought || reply.length > 0">
                        <div class="mb-9 flex flex-col" data-turn-writing>
                            <ChatAgentText :label="agentBar?.thinkingLabel ?? ''" :thought="thought" :reply="reply" />
                        </div>
                    </template>
                </Transition>
                <template v-if="refused">
                    <div class="mb-6 flex flex-col" data-turn-refused>
                        <ChatRefusedMessage
                            :text="refused.sent.body"
                            :reason="refused.reason"
                            @send-again="sendAgain"
                            @put-back="putBackRefused"
                            @discard="refused = null"
                        />
                    </div>
                </template>
            </PageScroll>
            <div ref="replySpace" aria-hidden="true" data-reply-space />
        </div>
        <div class="flex flex-col gap-1.5" :class="agentBar || agentMenu ? 'pb-1.5' : 'pb-3.5'" data-chat-footer>
            <template v-if="dock">
                <ChatDock :dock="dock" @emptied="composer?.focus()" />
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
            <template v-if="agentBar || agentMenu">
                <ChatAgentLine :bar="agentBar" :activity="agentActivity" :menu="agentMenu" />
            </template>
        </div>
    </div>
    <template v-if="selectedMark">
        <ChatMarkDialog
            :key="selectedMark.id"
            :mark="selectedMark"
            :detail="markDialog"
            :revision="revision"
            @close="forgetSelectedMark"
        />
    </template>
</template>

<style>
.chat-scroll {
    overflow-anchor: none;
    scrollbar-width: none;
}

.chat-scroll::-webkit-scrollbar {
    display: none;
}

.turn-writing-enter-active,
.turn-writing-leave-active {
    transition:
        opacity 180ms ease,
        translate 320ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.turn-writing-leave-active {
    position: absolute;
}

.turn-writing-enter-from {
    opacity: 0;
    translate: 0 10px;
}

.turn-writing-leave-to {
    opacity: 0;
}

.chat-message-land {
    animation: chat-message-land 320ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

@keyframes chat-message-land {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
}
</style>
