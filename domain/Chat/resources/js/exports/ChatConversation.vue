<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, toRef, useTemplateRef, watch } from "vue";
import { translate } from "@shared/translate";
import PageScroll from "@components/list/PageScroll.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import IconText from "@components/text/IconText.vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useFileDrop } from "@shared/useFileDrop";
import { useKeptPlace } from "@shared/useKeptPlace";
import { useGlidingTurns } from "../composables/useGlidingTurns";
import { useAgentText } from "../composables/useAgentText";
import { isReactionGiven, pressReaction } from "../chatReactions";
import { useChatEntries } from "../composables/useChatEntries";
import { useDraft } from "../composables/useDraft";
import { useShownMessage } from "../composables/useShownMessage";
import { useShownStarts } from "../composables/useShownStarts";
import { forgetUnsent, keepUnsent, newMessageKey, unsentMessages } from "../outbox";
import AgentStarts from "@domain/agents/exports/AgentStarts.vue";
import ChatAgentText from "../components/display/ChatAgentText.vue";
import ChatAgentLine from "../components/layout/ChatAgentLine.vue";
import ChatDock from "../components/dock/ChatDock.vue";
import ChatComposer from "../components/form/ChatComposer.vue";
import ChatRefusedMessage from "../components/form/ChatRefusedMessage.vue";
import ChatPendingMessage from "../components/list/ChatPendingMessage.vue";
import ChatTurn from "../components/conversation/ChatTurn.vue";
import ChatDivider from "../components/conversation/ChatDivider.vue";
import { timeLineOf } from "../components/conversation/chatTimes";
import { open as openedChat } from "@generated/routes/chats";
import {
    addReaction,
    removeReaction,
    store as writeChatMessage,
    update as updateMessage,
} from "@generated/routes/chats/messages";
import { useDialog } from "@shared/useDialog";
import type { ChatEntryData, ChatReplyData, ChatShowPage } from "@generated/types/chat";

/**
 * The conversation of one chat in any page or panel: its messages and marks in order, following the newest, with the
 * composer and the agent's line under them. A message that was not sent returns to the composer when that is still
 * untouched, and waits beside it otherwise.
 */

// ----------[ Types ]----------

type SentMessage = {
    key: string;
    chat: string;
    body: string;
    files: File[];
    replyTo: ChatReplyData | null;
    /** Kept by the browser from before the page was loaded. */
    isKept?: boolean;
};

type PendingMessage = Pick<SentMessage, "chat" | "body" | "replyTo"> & {
    isUnderReply: boolean;
};

type MessageValues = {
    key: string;
    body: string;
    files: File[];
    repliesToMessageId: string | null;
};

type RefusedMessage = {
    sent: SentMessage;
    reason: string | null;
};

/** The message whose text stands in the box to change; the key is the one of a message without an answer. */
type EditedMessage = {
    key: string | null;
    draft: string;
    save: (body: string) => void;
};

type Turn = {
    entry: ChatEntryData;
    marks: ChatEntryData[];
    continuesRun: boolean;
    showsReplyTo: boolean;
    isNewest: boolean;
    showsName: boolean;
    timeLine: string | null;
};

// ----------[ Setup ]----------

const props = defineProps<
    Required<Pick<ChatShowPage, "conversation" | "entries">> &
        Partial<
            Pick<
                ChatShowPage,
                | "newestEntries"
                | "agentBar"
                | "agentMenu"
                | "agentActivity"
                | "agentText"
                | "agentStarts"
                | "dock"
                | "agentMessageStates"
            >
        >
>();

const emit = defineEmits<{
    arrive: [entries: ChatEntryData[]];
    send: [];
}>();

defineOptions({
    inheritAttrs: false,
});

const SCROLL_BUFFER = 600;
/** From this status on the fault is the server's, such as while it starts. */
const SERVER_FAULT = 500;

/** How long each next try to send a message waits, in milliseconds. */
const RETRY_DELAYS = [1000, 3000, 8000];

const TOO_LARGE = 413;
const TOO_LARGE_REASON = translate("chat.frontend.exports.conversation.too_large");
const REPLY_TEXT_LENGTH = 140;

// ----------[ State ]----------

const replyingTo = ref<ChatReplyData | null>(null);
const pending = ref<PendingMessage | null>(null);
const refused = ref<RefusedMessage | null>(null);
const waiting = shallowRef<SentMessage[]>([]);
const editing = shallowRef<EditedMessage | null>(null);
/** The message sent last, with the words the writer gave it since. */
let sending: SentMessage | null = null;
/** The words the server got of it. */
let givenBody = "";
/** The entry it became, once the chat shows that. */
let sentEntryId: string | null = null;
/** Whether an answer about it is still awaited, also between two tries. */
let isAwaited = false;
let retryTimer: number | null = null;
let toldIds: ReadonlySet<string> = new Set();
const messageLog = useTemplateRef<HTMLElement>("messageLog");
const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");
const entriesBox = useTemplateRef<HTMLElement>("entriesBox");
const startsBlock = useTemplateRef<HTMLElement>("startsBlock");

const form = useForm({
    body: "",
    repliesToMessageId: null as string | null,
    files: [] as File[],
});

// ----------[ Composables ]----------

const { entries: shownEntries, generation, arrivedIds, isAtEnd, changeEntry } = useChatEntries(props);
const { thought, reply, writtenIds } = useAgentText(props, newestOthersIdOf);
const {
    shown: shownStarts,
    keptHeight,
    isInSight: areStartsInSight,
} = useShownStarts(
    () => props.agentStarts,
    () => thought.value !== "" || reply.value.length > 0,
    () => props.conversation.key,
    entriesBox,
    startsBlock,
);
const { isFollowing, followAgain, standAt } = useFollowBottom(messageLog, shownTextOf);

useKeptPlace(messageLog, {
    rows: "[data-turn]",
    content: () => shownEntries.value,
    firstKey: () => shownEntries.value[0]?.id,
    isFollowing,
});
const { positionBefore } = useGlidingTurns(messageLog, shownTextOf);
useDraft(() => props.conversation.key, toRef(form, "body"));

const { litId, showMessage, showNamed, forgetNamed } = useShownMessage(() => props.conversation.key, scrollToMessage);

const { isFileAbove, dropEvents } = useFileDrop(addFiles);

const dialog = useDialog();

// ----------[ Computed ]----------

const turns = computed(() => {
    const folded: Turn[] = [];
    const now = new Date();
    let previous: ChatEntryData | undefined;
    let previousMessage: ChatEntryData | undefined;
    let previousSpeaker: ChatEntryData | undefined;
    const others = new Set(shownEntries.value.filter(isOthersMessage).map((entry) => entry.actorId));
    const hasSeveralOthers = others.size > 1;

    for (const entry of shownEntries.value) {
        const last = folded.at(-1);

        if (last !== undefined && isGroupedWith(last.entry, entry)) {
            last.marks.push(entry);
        } else {
            const timeLine = timeLineOf(entry.at, previous?.at, now);

            folded.push({
                entry,
                marks: [entry],
                continuesRun: timeLine === null && isSameAuthorMessage(previous, entry),
                showsReplyTo: !isOthersMessage(entry) || !isReplyTo(previousMessage, entry),
                isNewest: entry.id === newestMessageId.value,
                showsName: isNewSpeaker(previousSpeaker, entry, hasSeveralOthers),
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
    if (pending.value === null) return null;

    const sentAt = new Date().toISOString();

    return timeLineOf(sentAt, shownEntries.value.at(-1)?.at, new Date());
});

const waitingHere = computed(() => waiting.value.filter((message) => message.chat === props.conversation.key));
const isBlank = computed(() => shownEntries.value.length === 0 && pending.value === null && refused.value === null);
const newestViewerMessageId = computed(() => shownEntries.value.findLast((entry) => entry.isByViewer)?.id);
const newestMessageId = computed(() => shownEntries.value.findLast(({ type }) => type === "message")?.id);

// ----------[ Watchers ]----------

watch(() => props.conversation.key, openChat);
watch(() => props.newestEntries, readOpenMark);
watch(() => props.dock, readOpenMark);
watch(generation, openAtNewest);

watch(
    () => props.conversation.key,
    () => composer.value?.focus(),
);

watch(newestViewerMessageId, forgetPending);

// Told once no message is being sent, as a page opened meanwhile would end the sending.
watch([arrivedIds, () => form.processing], tellOfArrivals);

// ----------[ Lifecycle ]----------

onMounted(openChat);

/** A message that waits for its next try is kept in the browser, and goes once the chat opens again. */
onBeforeUnmount(() => {
    if (retryTimer !== null) window.clearTimeout(retryTimer);
});

// ----------[ Methods ]----------

function newestEntryIdOf(): string | undefined {
    return shownEntries.value.at(-1)?.id;
}

function shownTextOf(): string {
    return [
        newestEntryIdOf(),
        pending.value?.body,
        shownStarts.value?.starts.length,
        thought.value,
        reply.value.map(({ html, code }) => html ?? code?.code),
    ].join();
}

function newestOthersIdOf(): string | undefined {
    return shownEntries.value.findLast(isOthersMessage)?.id;
}

function addFiles(files: File[]): void {
    if (!props.conversation.mayWrite) return;

    form.files = [...form.files, ...files];
    composer.value?.focus();
}

function writeMessage(): void {
    if (editing.value !== null) return saveChange(editing.value);

    const sent: SentMessage = {
        key: newMessageKey(),
        chat: props.conversation.key,
        body: form.body,
        files: form.files,
        replyTo: replyingTo.value,
    };

    forgetNamed(() => queueMessage(sent));
    form.body = "";
    form.files = [];
    replyingTo.value = null;
    void followAgain();
}

function startEdit(entry: ChatEntryData): void {
    if (isAwaited && sending !== null && entry.id === sentEntryId) return startChange(sending);

    fillBox(entry.text, null, (body) => saveEdit(entry, body));
}

/** Changes a message that has no answer yet; until that ends it is not sent. */
function startChange({ key, body }: SentMessage): void {
    fillBox(body, key, (changed) => changeUnsent(key, changed));
}

/** Puts the text of a message in the box; what was being written there waits until the change is saved or left. */
function fillBox(text: string, key: string | null, save: (body: string) => void): void {
    editing.value = { key, save, draft: editing.value?.draft ?? form.body };
    form.body = text;
    void nextTick(() => composer.value?.focus());
}

/** Takes back the newest message of the viewer, also one that is still on its way or was not sent. */
function editLast(): void {
    const unsent = waitingHere.value.at(-1) ?? messageOnItsWay() ?? refused.value?.sent;

    if (unsent !== undefined) return startChange(unsent);

    const last = shownEntries.value.findLast(isViewerMessage);

    if (last !== undefined) startEdit(last);
}

function messageOnItsWay(): SentMessage | undefined {
    const isHere = sending?.chat === props.conversation.key;

    return sending !== null && isHere && (isAwaited || pending.value !== null) ? sending : undefined;
}

function saveChange({ save }: EditedMessage): void {
    save(form.body);
    endEdit();
}

function endEdit(): void {
    form.body = editing.value?.draft ?? "";
    editing.value = null;

    if (!isAwaited) sendNext();
}

function saveEdit(entry: ChatEntryData, body: string): void {
    const restore = (): void => changeEntry(entry.id, { text: entry.text, isEdited: entry.isEdited });

    changeEntry(entry.id, { text: body, isEdited: true });
    useForm({ body }).submit(updateMessage({ inbox: props.conversation.key, message: entry.id }), {
        preserveScroll: true,
        preserveState: true,
        onError: restore,
        onHttpException: restore,
        onNetworkError: restore,
    });
}

/**
 * Gives a message without an answer its new words: in its place while it was not sent, and else sent after it with the same
 * key, by which the journal changes the message it has.
 */
function changeUnsent(key: string, body: string): void {
    const change = (message: SentMessage): SentMessage => (message.key === key ? { ...message, body } : message);
    const refusedMessage = refused.value?.sent;

    if (waiting.value.some((message) => message.key === key)) {
        waiting.value = waiting.value.map(change);
        waiting.value.filter((message) => message.key === key).forEach(keep);
    } else if (refusedMessage?.key === key) {
        refused.value = null;
        queueMessage(change(refusedMessage));
    } else if (sending !== null) {
        sending = change(sending);
        keep(sending);
        showOnItsWay(sending);

        if (!isAwaited) sendChanged(sending);
    }
}

/** Shows the message with its last words: on its way, or in the chat once that has it. */
function showOnItsWay({ body }: SentMessage): void {
    if (pending.value !== null) {
        pending.value = { ...pending.value, body };

        return;
    }

    const entry = shownEntries.value.find(({ id }) => id === sentEntryId);

    if (entry !== undefined && entry.text.trim() !== body.trim()) changeEntry(entry.id, { text: body, isEdited: true });
}

/** Sends new words for a message the journal has; its files are there already. */
function sendChanged(sent: SentMessage): void {
    sendMessage({ ...sent, files: [] });
}

/** Keeps the message for after a reload. A file cannot be kept, so a message with one is only sent now. */
function keep(sent: SentMessage): void {
    if (sent.files.length === 0) keepUnsent(sent);
}

function sendAgain(): void {
    const message = refused.value;

    if (message === null) return;

    refused.value = null;
    queueMessage(message.sent);
}

/** Sends the message, or has it wait for the one that is being sent, so they arrive in the order they were written. */
function queueMessage(sent: SentMessage): void {
    emit("send");

    keep(sent);

    if (isAwaited) waiting.value = [...waiting.value, sent];
    else sendMessage(sent);
}

/** Sends what got no answer before the page was loaded; the journal takes each only once. */
function sendUnsent(): void {
    const known = new Set([sending?.key, ...waiting.value.map(({ key }) => key)]);

    for (const message of unsentMessages(props.conversation.key)) {
        if (!known.has(message.key)) queueMessage({ ...message, files: [], isKept: true });
    }
}

/** Sends the next message that waits; one that is being changed goes once that is done. */
function sendNext(): void {
    const [next, ...others] = waiting.value;

    if (next === undefined || next.key === editing.value?.key) return;

    waiting.value = others;
    sendMessage(next);
}

/**
 * Sends the message. When no answer comes, such as while the journal updates or the connection drops, it is sent again by
 * itself a few times first: it may have arrived, and the journal takes it only once.
 */
function sendMessage(sent: SentMessage, attempt = 0): void {
    let isSettled = false;
    let hasArrived = false;

    takeOnItsWay(sent);
    form.transform(() => valuesOf(sent)).submit(writeChatMessage(sent.chat), {
        preserveScroll: true,
        onSuccess: () => {
            isSettled = true;
            hasArrived = true;
        },
        onError: (errors: Record<string, string>) => {
            isSettled = true;
            refuse(lastWordsOf(sent), Object.values(errors)[0] ?? null);
        },
        // The page of the web server itself would lie over the chat otherwise.
        onHttpException: (response: { status: number }) => {
            if (response.status < SERVER_FAULT) {
                isSettled = true;
                refuse(lastWordsOf(sent), response.status === TOO_LARGE ? TOO_LARGE_REASON : null);
            }

            return false;
        },
        onFinish: () => {
            if (!isSettled && attempt < RETRY_DELAYS.length) return sendLater(sent, attempt);

            const last = lastWordsOf(sent);

            isAwaited = false;

            if (hasArrived && last.body !== sent.body) return sendChanged(last);
            if (hasArrived) forgetUnsent(sent);
            if (!isSettled) refuse(last, null);

            sendNext();
        },
    });
}

function takeOnItsWay(sent: SentMessage): void {
    if (sending?.key !== sent.key) sentEntryId = shownIdOf(sent);

    sending = sent;
    givenBody = sent.body;
    isAwaited = true;
    retryTimer = null;

    if (sentEntryId !== null) return showOnItsWay(sent);

    pending.value = {
        chat: sent.chat,
        body: sent.body,
        replyTo: sent.replyTo,
        isUnderReply: reply.value.length > 0,
    };
}

/** Sends the message again in a while, with its last words, but not while the writer changes them. */
function sendLater(sent: SentMessage, attempt: number): void {
    retryTimer = window.setTimeout(() => {
        if (editing.value?.key === sent.key) sendLater(sent, attempt);
        else sendMessage(lastWordsOf(sent), attempt + 1);
    }, RETRY_DELAYS[attempt]);
}

/** The message with what the writer made of it since it was sent. */
function lastWordsOf(sent: SentMessage): SentMessage {
    return sending?.key === sent.key ? sending : sent;
}

/** The entry of a message this browser kept from before the page was loaded, when it is the last one the viewer wrote. */
function shownIdOf({ isKept, body }: SentMessage): string | null {
    const last = shownEntries.value.findLast(isViewerMessage);

    return isKept === true && last?.text.trim() === body.trim() ? last.id : null;
}

function isViewerMessage(entry: ChatEntryData): boolean {
    return entry.isByViewer && entry.type === "message";
}

function valuesOf(sent: SentMessage): MessageValues {
    return { key: sent.key, body: sent.body, files: sent.files, repliesToMessageId: sent.replyTo?.id ?? null };
}

function refuse(sent: SentMessage, reason: string | null): void {
    const before = refused.value?.sent;

    forgetUnsent(sent);

    pending.value = null;
    refused.value = { sent: before === undefined ? sent : joinedMessage(before, sent), reason };
}

/** Two messages that both were not sent, as one to send again. */
function joinedMessage(first: SentMessage, second: SentMessage): SentMessage {
    return {
        ...first,
        body: `${first.body}\n\n${second.body}`,
        files: [...first.files, ...second.files],
        replyTo: first.replyTo ?? second.replyTo,
    };
}

function tellOfArrivals(): void {
    if (form.processing) return;

    const arrived = shownEntries.value.filter(({ id }) => arrivedIds.value.has(id) && !toldIds.has(id));

    toldIds = arrivedIds.value;

    if (arrived.length > 0) emit("arrive", arrived);
}

/** The chat holds the message that was on its way, and shows the words the writer gave it meanwhile. */
function forgetPending(): void {
    if (pending.value === null) return;

    pending.value = null;
    sentEntryId = newestViewerMessageId.value ?? null;

    if (sending !== null && sending.body !== givenBody) showOnItsWay(sending);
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
    if (!props.conversation.mayWrite) return;

    const message = { inbox: props.conversation.key, message: entry.id };
    const { reactions } = entry;
    const isGiven = isReactionGiven(reactions, reaction);
    const restore = (): void => changeEntry(entry.id, { reactions });
    const options = {
        preserveScroll: true,
        preserveState: true,
        preserveUrl: true,
        only: ["entries"],
        onError: restore,
        onHttpException: restore,
        onNetworkError: restore,
    };
    changeEntry(entry.id, { reactions: pressReaction(reactions, reaction) });
    useForm({ reaction }).submit(isGiven ? removeReaction(message) : addReaction(message), options);
    void nextTick(() => composer.value?.focus());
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

function isGroupedWith(previous: ChatEntryData, entry: ChatEntryData): boolean {
    if (previous.type === "agent-message") return entry.type === "agent-message";
    if (previous.groupLine !== null) return previous.groupLine === entry.groupLine;

    return isStep(previous) && isStep(entry);
}

function isStep(entry: ChatEntryData): boolean {
    return entry.type === "mark" && !entry.isBoundary && !entry.isInline;
}

function isOthersMessage(entry: ChatEntryData): boolean {
    return entry.type === "message" && !entry.isByViewer;
}

/** Whether another than the last one speaks; the first one only counts in a chat of several others. */
function isNewSpeaker(
    previousSpeaker: ChatEntryData | undefined,
    entry: ChatEntryData,
    hasSeveralOthers: boolean,
): boolean {
    if (!isOthersMessage(entry)) return false;

    return previousSpeaker === undefined ? hasSeveralOthers : previousSpeaker.actorId !== entry.actorId;
}

function openMark(id: string): void {
    const found = shownEntries.value.find((entry) => entry.id === id);

    if (!found) return;

    if (found.href !== null) {
        router.visit(found.href, { preserveScroll: true, preserveState: true });

        return;
    }

    const markOf = () => shownEntries.value.find((entry) => entry.id === id) ?? found;

    dialog.open(
        { ...props.conversation.markDialog, recordId: id },
        { title: found.text, props: () => ({ mark: markOf() }) },
    );
}

function readOpenMark(): void {
    if (dialog.opened.value?.reference.key === props.conversation.markDialog.key) dialog.reload();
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

function fadeWhereItStands(line: Element): void {
    if (!(line instanceof HTMLElement)) return;

    const isWrittenOut = line.querySelector("[data-chat-reply]") !== null;

    line.hidden = isWrittenOut;
    line.style.top = `${positionBefore(line)}px`;
}

function spaceBelow(index: number): string {
    if (turns.value[index]?.entry.type !== "message") return "mb-6";

    return turns.value[index + 1]?.continuesRun === true ? "mb-0" : "mb-2";
}

/** Opens at the message the address names, or else at the newest; only a chat whose first unread one is so far back that the newest is not read yet opens there. */
async function openAtNewest(): Promise<void> {
    await nextTick();

    if (showNamed()) return;

    const firstUnreadKey = props.entries.firstUnreadKey;
    const firstUnread = firstUnreadKey === null ? null : document.getElementById(`message-${firstUnreadKey}`);

    standAt(
        firstUnread === null || props.entries.isAtEnd ? (messageLog.value?.scrollHeight ?? 0) : firstUnread.offsetTop,
    );
}

/** A reply line goes to its message, also when that stands further back than what was read. */
function followReplyLine(event: MouseEvent): void {
    const line = (event.target as HTMLElement).closest<HTMLAnchorElement>("[data-chat-reply-to]");

    if (line === null) return;

    const id = line.hash.slice("#message-".length);

    event.preventDefault();

    showMessage(id);
}

/** To the newest message; when the reader stands around an older one, the end of the chat is read first. */
function goToNewest(): void {
    forgetNamed(() => {
        if (isAtEnd.value) return void followAgain();

        router.reload({
            only: ["entries"],
            reset: ["entries"],
            preserveUrl: true,
            onSuccess: () => void followAgain(),
        });
    });
}

/** Puts the message in the middle and stays there, also as the chat grows. */
function scrollToMessage(id: string): boolean {
    const message = document.getElementById(`message-${id}`);

    if (message === null) return false;

    message.scrollIntoView({ block: "center" });
    standAt(messageLog.value?.scrollTop ?? 0);
    message.focus({ preventScroll: true });

    return true;
}

function isLit(turn: Turn): boolean {
    return turn.marks.some(({ id }) => id === litId.value);
}

async function openChat(): Promise<void> {
    await openAtNewest();
    sendUnsent();
    useForm({}).post(openedChat(props.conversation.key).url, {
        async: true,
        preserveScroll: true,
        preserveState: true,
        only: ["layout"],
    });
}

function focusMessageBox(): void {
    composer.value?.focus();
}

// ----------[ Exports ]----------

defineExpose({ focusMessageBox });
</script>

<template>
    <div
        class="@container relative flex h-full min-h-0 flex-1 flex-col gap-2 px-[clamp(12px,4%,24px)]"
        data-chat-conversation
        v-on="dropEvents"
    >
        <template v-if="isFileAbove">
            <div
                class="pointer-events-none absolute inset-2 z-(--z-strip) flex items-center justify-center rounded-field border-2 border-dashed border-border-2 bg-bg/85"
                data-file-drop
            >
                <IconText icon="file" :text="translate('chat.frontend.exports.conversation.drop_files')" />
            </div>
        </template>
        <div
            ref="messageLog"
            class="chat-scroll relative min-h-0 flex-1 overflow-y-auto"
            role="log"
            aria-live="off"
            :aria-label="conversation.title"
            @click="followReplyLine"
        >
            <PageScroll
                :key="`${conversation.key}:${generation}`"
                data="entries"
                :buffer="SCROLL_BUFFER"
                class="flex flex-col pt-[22px] pb-[18px]"
                :class="{ 'min-h-full': isBlank }"
                :style="keptHeight > 0 ? { minHeight: `${keptHeight}px` } : undefined"
            >
                <!-- One box without a size of its own, so Inertia finds no row to hold: useKeptPlace holds the place. -->
                <div ref="entriesBox" class="contents" data-chat-entries>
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
                            class="relative flex flex-col gap-2"
                            :class="[
                                spaceBelow(index),
                                { 'chat-message-land': landsAnew(turn.entry.id), 'chat-message-lit': isLit(turn) },
                            ]"
                            data-turn
                        >
                            <ChatTurn
                                @open-mark="openMark"
                                :turn="turn"
                                :conversation="conversation"
                                :agent-message-states="agentMessageStates"
                                @read-again="readAgain"
                                @reply-to="replyTo"
                                @quote="quote"
                                @edit="startEdit"
                                @react="react"
                            />
                        </div>
                    </template>
                    <template v-if="pending && !pending.isUnderReply">
                        <ChatPendingMessage
                            :text="pending.body"
                            :reply-to="pending.replyTo"
                            :time-line="pendingTimeLine"
                            :is-first="shownEntries.length === 0"
                        />
                    </template>
                    <Transition name="turn-writing" @before-leave="fadeWhereItStands">
                        <div
                            v-if="thought || reply.length > 0"
                            class="flex flex-col"
                            :class="pending?.isUnderReply ? 'mb-2' : 'mb-9'"
                            data-turn-writing
                        >
                            <ChatAgentText :label="agentBar?.thinkingLabel ?? ''" :thought="thought" :reply="reply" />
                        </div>
                    </Transition>
                    <template v-if="pending?.isUnderReply">
                        <ChatPendingMessage
                            :text="pending.body"
                            :reply-to="pending.replyTo"
                            :time-line="pendingTimeLine"
                            :is-first="false"
                        />
                    </template>
                    <template v-for="(message, index) in waitingHere" :key="`waiting-${index}`">
                        <ChatPendingMessage
                            :text="message.body"
                            :reply-to="message.replyTo"
                            :time-line="null"
                            :is-first="false"
                        />
                    </template>
                    <Transition name="agent-starts" @before-leave="fadeWhereItStands">
                        <div v-if="shownStarts" ref="startsBlock" class="mb-9 w-full" data-chat-starts>
                            <AgentStarts :starts="shownStarts" />
                        </div>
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
                </div>
            </PageScroll>
        </div>
        <div
            class="relative flex flex-col gap-1.5"
            :class="agentBar || agentMenu ? 'pb-1.5' : 'pb-3.5'"
            data-chat-footer
        >
            <template v-if="!isFollowing && !isBlank">
                <div class="pointer-events-none absolute inset-x-0 bottom-full z-(--z-strip) mb-4 flex justify-center">
                    <SecondaryButton
                        size="small"
                        class="pointer-events-auto shadow-pop"
                        data-to-newest
                        @click="goToNewest"
                    >
                        <IconText
                            icon="chevron-down"
                            :text="translate('chat.frontend.exports.conversation.to_newest')"
                        />
                    </SecondaryButton>
                </div>
            </template>
            <template v-if="dock">
                <ChatDock :key="dock.chatKey" :dock="dock" @emptied="composer?.focus()" />
            </template>
            <template v-if="conversation.mayWrite">
                <ChatComposer
                    ref="composer"
                    v-model="form.body"
                    v-model:files="form.files"
                    :placeholder="conversation.composerPlaceholder"
                    :send-label="conversation.sendLabel"
                    :is-sending="false"
                    :reply-to="replyingTo"
                    :stop="agentBar?.stop ?? null"
                    @send="writeMessage"
                    :is-editing="editing !== null"
                    @cancel-reply="replyingTo = null"
                    @cancel-edit="endEdit"
                    @edit-last="editLast"
                    @stop="stopTurn"
                />
            </template>
            <template v-else>
                <p class="py-3 text-center text-small text-text-3" data-chat-reads-along>
                    {{ translate("chat.frontend.exports.conversation.reads_along") }}
                </p>
            </template>
            <template v-if="agentBar || agentMenu">
                <ChatAgentLine
                    :bar="agentBar"
                    :activity="agentActivity"
                    :menu="agentMenu"
                    :is-start-in-sight="areStartsInSight"
                />
            </template>
        </div>
    </div>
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

.agent-starts-enter-active,
.agent-starts-leave-active {
    transition: opacity 180ms ease;
}

.agent-starts-leave-active {
    position: absolute;
}

.agent-starts-enter-from,
.agent-starts-leave-to {
    opacity: 0;
}

/* The message a link went to: a wash behind it that stays a moment and then fades. */
.chat-message-lit::before {
    content: "";
    position: absolute;
    inset: -8px -10px;
    border-radius: 10px;
    background: color-mix(in srgb, var(--tone-work) 16%, transparent);
    pointer-events: none;
    animation: chat-message-lit 1600ms ease-in both;
}

@keyframes chat-message-lit {
    60% {
        opacity: 1;
    }
    to {
        opacity: 0;
    }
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
