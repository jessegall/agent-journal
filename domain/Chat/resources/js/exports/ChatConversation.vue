<script setup lang="ts">
import { router, useForm, useHttp } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, onMounted, provide, ref, shallowRef, toRef, useTemplateRef, watch } from "vue";
import { isBeingDeleted } from "@shared/askedActions";
import { translate } from "@shared/translate";
import PageScroll from "@components/list/PageScroll.vue";
import QuietLine from "@components/list/QuietLine.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import IconText from "@components/text/IconText.vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useFileDrop } from "@shared/useFileDrop";
import { useKeptPlace } from "@shared/useKeptPlace";
import { useGlidingTurns } from "../composables/useGlidingTurns";
import { useAgentText } from "../composables/useAgentText";
import { useAgentActivity } from "../composables/useAgentActivity";
import { isReactionGiven, pressReaction } from "../chatReactions";
import { standsInChat, turnToJoin } from "../components/conversation/turnEntries";
import { useCardPlaces } from "../composables/useCardPlaces";
import { useChatEntries } from "../composables/useChatEntries";
import { useDraft } from "../composables/useDraft";
import { useShownMessage } from "../composables/useShownMessage";
import { useShownStarts } from "../composables/useShownStarts";
import { useStartShow } from "../composables/useStartShow";
import { forgetUnsent, keepUnsent, newMessageKey, unsentMessages } from "../outbox";
import { keepPictures } from "../sentImages";
import AgentStarts from "@domain/agents/exports/AgentStarts.vue";
import ChatAgentText from "../components/display/ChatAgentText.vue";
import ChatAgentLine from "../components/layout/ChatAgentLine.vue";
import ChatDock from "../components/dock/ChatDock.vue";
import ChatComposer from "../components/form/ChatComposer.vue";
import ChatRefusedMessage from "../components/form/ChatRefusedMessage.vue";
import ChatPendingMessage from "../components/list/ChatPendingMessage.vue";
import ChatTurn from "../components/conversation/ChatTurn.vue";
import ChatDivider from "../components/conversation/ChatDivider.vue";
import QuoteOffer from "../components/conversation/QuoteOffer.vue";
import { saidDraft, suggestionOf, type AutomationDraft } from "../components/automation/automationDraft";
import { automationFromMessage, pendingAutomationDraft } from "../openAutomation";
import { timeLineOf } from "../components/conversation/chatTimes";
import { open as openedChat } from "@generated/routes/chats";
import {
    addReaction,
    removeReaction,
    store as writeChatMessage,
    update as updateMessage,
} from "@generated/routes/chats/messages";
import { CAUSE_HEADER, AUTOMATIC } from "@shared/automaticRequests";
import { useDialog } from "@shared/useDialog";
import type { AgentStartsData } from "@generated/types/agents";
import type { ChatAutomationChoicesData, ChatEntryData, ChatReplyData, ChatShowPage, DockItemData } from "@generated/types/chat";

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
    revision?: number;
    isKept?: boolean;
};

type PendingMessage = Pick<SentMessage, "chat" | "body" | "files" | "replyTo"> & {
    isUnderReply: boolean;
};

type MessageValues = {
    key: string;
    revision: number;
    body: string;
    files: File[];
    repliesToMessageId: string | null;
};

type RefusedMessage = {
    sent: SentMessage;
    reason: string | null;
};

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

const props =
    defineProps<
        Pick<
            ChatShowPage,
            | "conversation"
            | "entries"
            | "newestEntries"
            | "agentBar"
            | "agentMenu"
            | "agentActivity"
            | "agentText"
            | "agentStarts"
            | "dock"
            | "agentMessageStates"
            | "subagentStates"
        > & { automationChoices?: ChatAutomationChoicesData | null; automationHref?: string }
    >();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    arrive: [entries: ChatEntryData[]];
    send: [];
    startShow: [isAlone: boolean];
}>();

const SCROLL_BUFFER = 600;
const SERVER_FAULT = 500;
const RETRY_DELAYS = [1000, 3000, 8000];
const TOO_LARGE = 413;
const TOO_LARGE_REASON = translate("chat.frontend.exports.conversation.too_large");
const REPLY_TEXT_LENGTH = 140;

// ----------[ State ]----------

const replyingTo = ref<ChatReplyData | null>(null);
const pending = ref<PendingMessage | null>(null);
const refused = shallowRef<RefusedMessage[]>([]);
const waiting = shallowRef<SentMessage[]>([]);
const editing = shallowRef<EditedMessage | null>(null);
const hasNews = ref(false);
let sending: SentMessage | null = null;
let givenBody = "";
let sentEntryId: string | null = null;
let isAwaited = false;
let retryTimer: number | null = null;
let toldIds: ReadonlySet<string> = new Set();
const messageLog = useTemplateRef<HTMLElement>("messageLog");
const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");
const entriesBox = useTemplateRef<HTMLElement>("entriesBox");
const startsBlock = useTemplateRef<HTMLElement>("startsBlock");

const opening = useHttp({});
const form = useForm({
    body: "",
    repliesToMessageId: null as string | null,
    files: [] as File[],
});

// ----------[ Composables ]----------

const { entries, generation, arrivedIds, isAtEnd, changeEntry } = useChatEntries(props);
const shownEntries = computed(() => entries.value.filter((entry) => !isBeingDeleted(entry.id)));
const { thought, reply, writtenIds } = useAgentText(props, newestOthersIdOf);
const activity = useAgentActivity(props);

const {
    shown: shownStarts,
    keptHeight,
    isInSight: areStartsInSight,
} = useShownStarts(
    () => props.agentStarts,
    isAnswering,
    () => props.conversation.key,
    entriesBox,
    startsBlock,
);

const {
    shown: startShown,
    isShowing: isStartShowing,
    isAlone: isStartAlone,
    isFading: isStartFading,
} = useStartShow(startsToShow, () => props.conversation.key);
const { isFollowing, followAgain, standAt } = useFollowBottom(messageLog, shownTextOf, {
    followsWhenAway: false,
});
const { positionBefore } = useGlidingTurns(messageLog, shownTextOf);
const { litId, showMessage, showNamed, forgetNamed } = useShownMessage(() => props.conversation.key, scrollToMessage);
const { isFileAbove, dropEvents } = useFileDrop(addFiles);

const {
    dock: shownDock,
    places: cardPlaces,
    joinedIds,
    startLooking,
    stopLooking,
    toggleCard,
    joinDone,
} = useCardPlaces({
    list: messageLog,
    content: entriesBox,
    dock: () => props.dock,
    entries: () => shownEntries.value,
    isAtEnd,
    seen: closeSeen,
    lost: readAgain,
});

const dialog = useDialog();

provide(automationFromMessage, openSaidDraft);

// ----------[ Computed ]----------

const canDraftAutomation = computed(() => props.conversation.mayWrite && !!props.automationHref);
const suggestedAutomation = computed(() => {
    const choices = props.automationChoices;

    return canDraftAutomation.value && choices && editing.value === null && form.files.length === 0
        ? suggestionOf(form.body, choices)
        : null;
});

const turns = computed(() => {
    const folded: Turn[] = [];
    const now = new Date();
    let previous: ChatEntryData | undefined;
    let previousMessage: ChatEntryData | undefined;
    let previousSpeaker: ChatEntryData | undefined;
    const others = new Set(shownEntries.value.filter(isOthersMessage).map((entry) => entry.actorId));
    const hasSeveralOthers = others.size > 1;

    for (const entry of shownEntries.value) {
        const joined = turnToJoin(folded, entry);

        if (joined !== undefined) {
            joined.marks.push(entry);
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

const cardGroups = computed(() => turns.value.filter(({ entry }) => standsInChat(entry)).map(({ marks }) => marks));

const newestSubagentIds = computed(() => {
    if (!isAtEnd.value) return new Set<string>();

    const newest = shownEntries.value.flatMap(({ id, subagentMessage }): [string, string][] =>
        subagentMessage ? [[subagentMessage.agentId, id]] : [],
    );

    return new Set(new Map(newest).values());
});

const toNewestLabel = computed(() =>
    hasNews.value
        ? translate("chat.frontend.exports.conversation.new_messages")
        : translate("chat.frontend.exports.conversation.to_newest"),
);
const pendingTimeLine = computed(() => {
    if (pending.value === null) return null;

    const sentAt = new Date().toISOString();

    return timeLineOf(sentAt, shownEntries.value.at(-1)?.at, new Date());
});

const waitingHere = computed(() => waiting.value.filter((message) => message.chat === props.conversation.key));
const isBlank = computed(() => shownEntries.value.length === 0 && pending.value === null && refused.value.length === 0);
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
watch(() => shownEntries.value.at(-1)?.id, noteNews);
watch(isFollowing, forgetNews);
watch(cardGroups, joinDone, { immediate: true });
watch([arrivedIds, () => form.processing], tellOfArrivals);
watch(isStartAlone, tellOfStartShow, { immediate: true });

// ----------[ Lifecycle ]----------

useKeptPlace(messageLog, {
    rows: "[data-turn]",
    content: () => [shownEntries.value, joinedIds.value],
    firstKey: () => shownEntries.value[0]?.id,
    isFollowing,
});

useDraft(() => props.conversation.key, toRef(form, "body"));
onMounted(openChat);

onBeforeUnmount(() => {
    if (retryTimer !== null) window.clearTimeout(retryTimer);
});

// ----------[ Methods ]----------

/** Whether the agent has begun to think or answer. */
function isAnswering(): boolean {
    return thought.value !== "" || reply.value.length > 0;
}

/** The first start of the chat's agent, which plays from the first frame until the agent answers. */
function startsToShow(): AgentStartsData | null {
    return isAnswering() ? null : props.agentStarts;
}

/** Tells the page whether the start show stands alone, so it hides what stands around the chat too. */
function tellOfStartShow(isAlone: boolean): void {
    emit("startShow", isAlone);
}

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

    if (isFollowing.value) void followAgain();
}

function startEdit(entry: ChatEntryData): void {
    if (isAwaited && sending !== null && entry.id === sentEntryId) return startChange(sending);

    fillBox(entry.text, null, (body) => saveEdit(entry, body));
}

function startChange({ key, body }: SentMessage): void {
    fillBox(body, key, (changed) => changeUnsent(key, changed));
}

function fillBox(text: string, key: string | null, save: (body: string) => void): void {
    editing.value = { key, save, draft: editing.value?.draft ?? form.body };
    form.body = text;
    void nextTick(() => composer.value?.focus());
}

function editLast(): void {
    const unsent = waitingHere.value.at(-1) ?? messageOnItsWay() ?? refused.value.at(-1)?.sent;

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

function changeUnsent(key: string, body: string): void {
    const change = (message: SentMessage): SentMessage =>
        message.key === key ? { ...message, body, revision: (message.revision ?? 0) + 1 } : message;
    const refusedMessage = refused.value.find(({ sent }) => sent.key === key)?.sent;

    if (waiting.value.some((message) => message.key === key)) {
        waiting.value = waiting.value.map(change);
        waiting.value.filter((message) => message.key === key).forEach(keep);
    } else if (refusedMessage !== undefined) {
        dropRefused(key);
        queueMessage(change(refusedMessage));
    } else if (sending !== null) {
        sending = change(sending);
        keep(sending);
        showOnItsWay(sending);

        if (!isAwaited) sendChanged(sending);
    }
}

function showOnItsWay({ body }: SentMessage): void {
    if (pending.value !== null) {
        pending.value = { ...pending.value, body };

        return;
    }

    const entry = shownEntries.value.find(({ id }) => id === sentEntryId);

    if (entry !== undefined && entry.text.trim() !== body.trim()) changeEntry(entry.id, { text: body, isEdited: true });
}

function sendChanged(sent: SentMessage): void {
    sendMessage({ ...sent, files: [] });
}

function keep(sent: SentMessage): void {
    if (sent.files.length === 0) keepUnsent(sent);
}

function sendAgain(key: string): void {
    const message = refused.value.find(({ sent }) => sent.key === key);

    if (message === undefined) return;

    dropRefused(key);
    queueMessage(message.sent);
}

function dropRefused(key: string): void {
    refused.value = refused.value.filter(({ sent }) => sent.key !== key);
}

function queueMessage(sent: SentMessage): void {
    emit("send");

    keep(sent);

    if (isAwaited) waiting.value = [...waiting.value, sent];
    else sendMessage(sent);
}

function sendUnsent(): void {
    const known = new Set([sending?.key, ...waiting.value.map(({ key }) => key)]);

    for (const message of unsentMessages(props.conversation.key)) {
        if (!known.has(message.key)) queueMessage({ ...message, files: [], isKept: true });
    }
}

function sendNext(): void {
    const [next, ...others] = waiting.value;

    if (next === undefined || next.key === editing.value?.key) return;

    waiting.value = others;
    sendMessage(next);
}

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
        files: sent.files,
        replyTo: sent.replyTo,
        isUnderReply: reply.value.length > 0,
    };
}

function sendLater(sent: SentMessage, attempt: number): void {
    retryTimer = window.setTimeout(() => {
        if (editing.value?.key === sent.key) sendLater(sent, attempt);
        else sendMessage(lastWordsOf(sent), attempt + 1);
    }, RETRY_DELAYS[attempt]);
}

function lastWordsOf(sent: SentMessage): SentMessage {
    return sending?.key === sent.key ? sending : sent;
}

function shownIdOf({ isKept, body }: SentMessage): string | null {
    const last = shownEntries.value.findLast(isViewerMessage);

    return isKept === true && last?.text.trim() === body.trim() ? last.id : null;
}

function isViewerMessage(entry: ChatEntryData): boolean {
    return entry.isByViewer && entry.type === "message";
}

function valuesOf(sent: SentMessage): MessageValues {
    return {
        key: sent.key,
        revision: sent.revision ?? 0,
        body: sent.body,
        files: sent.files,
        repliesToMessageId: sent.replyTo?.id ?? null,
    };
}

function refuse(sent: SentMessage, reason: string | null): void {
    forgetUnsent(sent);

    pending.value = null;
    // Each refused message stays apart, in the order written, with its own reply and files.
    refused.value = [...refused.value.filter((message) => message.sent.key !== sent.key), { sent, reason }];
}

function tellOfArrivals(): void {
    if (form.processing) return;

    const arrived = shownEntries.value.filter(({ id }) => arrivedIds.value.has(id) && !toldIds.has(id));

    toldIds = arrivedIds.value;

    if (arrived.length > 0) emit("arrive", arrived);
}

function forgetPending(): void {
    if (pending.value === null) return;

    const { files } = pending.value;

    pending.value = null;
    sentEntryId = newestViewerMessageId.value ?? null;
    keepPictures(files, shownEntries.value.find(({ id }) => id === sentEntryId)?.attachments ?? []);

    if (sending !== null && sending.body !== givenBody) showOnItsWay(sending);
}

function putBackRefused(key: string): void {
    const message = refused.value.find(({ sent }) => sent.key === key)?.sent;

    if (message === undefined) return;

    form.body = form.body === "" ? message.body : `${form.body}\n\n${message.body}`;
    form.files = [...form.files, ...message.files];
    replyingTo.value = replyingTo.value ?? message.replyTo;
    dropRefused(key);
    void nextTick(() => composer.value?.focus());
}

function stopTurn(): void {
    const bar = props.agentBar;

    if (!bar.stop) return;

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

/** Closes the docked card of a record whose end the reader has seen in the chat. */
function closeSeen({ close }: DockItemData): void {
    if (!props.conversation.mayWrite || close.href === null) return;

    router.visit(close.href, {
        method: close.method,
        only: ["dock"],
        headers: { [CAUSE_HEADER]: AUTOMATIC },
        async: true,
        showProgress: false,
        preserveScroll: true,
        preserveState: true,
        preserveUrl: true,
    });
}

function replyTo(entry: ChatEntryData): void {
    replyingTo.value = {
        id: entry.id,
        authorName: entry.author.name,
        text: entry.text.slice(0, REPLY_TEXT_LENGTH),
        isByViewer: entry.isByViewer,
    };
    void nextTick(() => composer.value?.focus());
}

function quote(entry: ChatEntryData): void {
    addQuote(entry.text);
}

function quoteWords(messageId: string, words: string): void {
    const entry = shownEntries.value.find(({ id }) => id === messageId);

    if (entry === undefined) return;

    addQuote(words);
    replyTo(entry);
}

function automateWords(messageId: string, words: string): void {
    const entry = shownEntries.value.find(({ id }) => id === messageId);

    if (entry !== undefined) openSaidDraft(words, entry.actorId);
}

function openSaidDraft(words: string, authorId: string): void {
    const author = props.automationChoices?.speakers.find(({ value }) => value === authorId);
    const draft = saidDraft(words, author?.value ?? null);

    if (draft !== null) openDraft(draft);
}

function openDraft(draft: AutomationDraft): void {
    if (props.automationHref && canDraftAutomation.value) {
        pendingAutomationDraft.value = { place: `inbox:${props.conversation.key}`, draft };
        router.visit(props.automationHref, { preserveScroll: true, preserveState: true });
    }
}

function openSuggestion(): void {
    const draft = suggestedAutomation.value;

    if (draft !== null) openDraft(draft);
}

function addQuote(text: string): void {
    const quoted = text
        .split("\n")
        .map((line) => `> ${line}`)
        .join("\n");
    form.body = form.body === "" ? `${quoted}\n\n` : `${form.body}\n\n${quoted}\n\n`;
    void nextTick(() => composer.value?.focus());
}

function isOthersMessage(entry: ChatEntryData): boolean {
    return entry.type === "message" && !entry.isByViewer;
}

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

function landsAnew({ id, subagentMessage }: ChatEntryData): boolean {
    // A subagent that starts has a moment of its own.
    return arrivedIds.value.has(id) && !writtenIds.value.has(id) && subagentMessage?.type !== "job";
}

function fadeWhereItStands(line: Element): void {
    if (!(line instanceof HTMLElement)) return;

    const isWrittenOut = line.querySelector("[data-chat-reply]") !== null;

    line.hidden = isWrittenOut;
    line.style.top = `${positionBefore(line)}px`;
}

function spaceBelow(index: number): string {
    const next = index + 1;

    if (isSubagentTurn(index) || isSubagentTurn(next)) return "mb-4";
    if (turns.value[index]?.entry.type !== "message") return "mb-6";

    return turns.value[next]?.continuesRun === true ? "mb-0" : "mb-2";
}

/** Whether the turn shows what an agent and its subagents wrote each other, whose branches span the space around it. */
function isSubagentTurn(index: number): boolean {
    return turns.value[index]?.entry.type === "subagent-message";
}

async function openAtNewest(): Promise<void> {
    stopLooking();
    await nextTick();
    standAtNewest();
    startLooking();
}

function standAtNewest(): void {
    if (showNamed()) return;

    const firstUnreadKey = props.entries.firstUnreadKey;
    const firstUnread = firstUnreadKey === null ? null : document.getElementById(`message-${firstUnreadKey}`);

    standAt(
        firstUnread === null || props.entries.isAtEnd ? (messageLog.value?.scrollHeight ?? 0) : firstUnread.offsetTop,
    );
}

function followReplyLine(event: MouseEvent): void {
    const line = (event.target as HTMLElement).closest<HTMLAnchorElement>("[data-chat-reply-to]");

    if (line === null) return;

    const id = line.hash.slice("#message-".length);

    event.preventDefault();

    showMessage(id);
}

/** Keeps that something came in below while the reader stands higher up; a newest entry that went is no news. */
function noteNews(_: string | undefined, before: string | undefined): void {
    const isAdded = shownEntries.value.some(({ id }) => id === before);

    hasNews.value ||= isAdded && !isFollowing.value;
}

function forgetNews(): void {
    hasNews.value = false;
}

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
    void opening.post(openedChat(props.conversation.key).url);
}

function focusMessageBox(): void {
    composer.value?.focus();
}

// ----------[ Exports ]----------

defineExpose({
    focusMessageBox,
});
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
            class="chat-scroll relative min-h-0 flex-1 overflow-y-auto transition-opacity duration-[600ms]"
            :class="isStartAlone ? 'invisible opacity-0' : 'opacity-100'"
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
                                { 'chat-message-land': landsAnew(turn.entry), 'chat-message-lit': isLit(turn) },
                            ]"
                            data-turn
                        >
                            <ChatTurn
                                @open-mark="openMark"
                                :turn="turn"
                                :conversation="conversation"
                                :agent-message-states="agentMessageStates"
                                :subagent-states="subagentStates"
                                :newest-subagent-ids="newestSubagentIds"
                                :arrived-ids="arrivedIds"
                                :card-places="cardPlaces"
                                @toggle-card="toggleCard"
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
                            :files="pending.files"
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
                            <ChatAgentText :label="agentBar.thinkingLabel" :thought="thought" :reply="reply" />
                        </div>
                    </Transition>
                    <template v-if="pending?.isUnderReply">
                        <ChatPendingMessage
                            :text="pending.body"
                            :files="pending.files"
                            :reply-to="pending.replyTo"
                            :time-line="pendingTimeLine"
                            :is-first="false"
                        />
                    </template>
                    <template v-for="(message, index) in waitingHere" :key="`waiting-${index}`">
                        <ChatPendingMessage
                            :text="message.body"
                            :files="message.files"
                            :reply-to="message.replyTo"
                            :time-line="null"
                            :is-first="false"
                        />
                    </template>
                    <Transition name="agent-starts" @before-leave="fadeWhereItStands">
                        <div
                            v-if="shownStarts && !isStartShowing"
                            ref="startsBlock"
                            class="mb-9 w-full"
                            data-chat-starts
                        >
                            <AgentStarts :starts="shownStarts" />
                        </div>
                    </Transition>
                    <div
                        v-for="message in refused"
                        :key="message.sent.key"
                        class="mb-6 flex flex-col"
                        data-turn-refused
                    >
                        <ChatRefusedMessage
                            :text="message.sent.body"
                            :reason="message.reason"
                            @send-again="sendAgain(message.sent.key)"
                            @put-back="putBackRefused(message.sent.key)"
                            @discard="dropRefused(message.sent.key)"
                        />
                    </div>
                </div>
            </PageScroll>
            <template v-if="conversation.mayWrite">
                <QuoteOffer
                    :log="messageLog"
                    :offers-automation="canDraftAutomation"
                    @quote="quoteWords"
                    @automate="automateWords"
                />
            </template>
        </div>
        <template v-if="startShown">
            <div
                class="absolute inset-0 flex items-center justify-center px-[clamp(12px,4%,24px)] transition-opacity duration-[600ms]"
                :class="isStartFading ? 'pointer-events-none opacity-0' : 'opacity-100'"
                data-chat-start-show
            >
                <div class="w-full max-w-[460px]"><AgentStarts :starts="startShown" /></div>
            </div>
        </template>
        <div
            class="relative flex flex-col gap-1.5 pb-1.5 transition-opacity duration-[600ms]"
            :class="isStartAlone ? 'invisible opacity-0' : 'opacity-100'"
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
                        <IconText icon="chevron-down" :text="toNewestLabel" />
                    </SecondaryButton>
                </div>
            </template>
            <ChatDock :key="shownDock.chatKey" :dock="shownDock" @emptied="composer?.focus()" />
            <template v-if="conversation.mayWrite">
                <QuietLine
                    v-if="suggestedAutomation"
                    icon="bolt"
                    :text="translate('chat.frontend.automations.make')"
                    class="mx-4"
                    data-make-automation
                    @click="openSuggestion"
                />
                <ChatComposer
                    ref="composer"
                    v-model="form.body"
                    v-model:files="form.files"
                    :placeholder="conversation.composerPlaceholder"
                    :send-label="conversation.sendLabel"
                    :is-sending="false"
                    :reply-to="replyingTo"
                    :stop="agentBar.stop"
                    @send="writeMessage"
                    :is-editing="editing !== null"
                    @cancel-reply="replyingTo = null"
                    @cancel-edit="endEdit"
                    @edit-last="editLast"
                    @stop="stopTurn"
                />
            </template>
            <ChatAgentLine
                :bar="agentBar"
                :activity="activity"
                :menu="agentMenu"
                :is-start-in-sight="areStartsInSight"
            />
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
