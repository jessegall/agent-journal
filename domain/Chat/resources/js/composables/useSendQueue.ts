import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowReactive, shallowRef, toRef, watch } from "vue";
import { newBrowserKey } from "@shared/browserKey";
import { ownFile, useOwnFiles } from "@shared/ownFiles";
import { passesByItself, SEND_AGAIN_PAUSES, sendAfterPause, wasAway } from "@shared/sendAgain";
import { translate } from "@shared/translate";
import { store as writeChatMessage } from "@generated/routes/chats/messages";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import { isMessage, isViewerMessage, type ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { forgetUnsent, keepUnsent, keepUnsentFiles, unsentFiles, type UnsentMessage, unsentMessages } from "../outbox";
import { keepPictures } from "../sentImages";
import { useLostMessageReport } from "./useLostMessageReport";

type SentMessage = {
    key: string;
    chat: string;
    body: string;
    files: File[];
    replyTo: ChatReplyData | null;
    revision?: number;
    isKept?: boolean;
    /** What stood above the box when Send was pressed. */
    seen?: string[];
};

type PendingMessage = Pick<SentMessage, "chat" | "body" | "files" | "replyTo">;

type MessageValues = {
    key: string;
    revision: number;
    body: string;
    files: File[];
    repliesToMessageId: string | null;
    seen: string[];
};

type RefusedMessage = {
    sent: SentMessage;
    reason: string | null;
};

type SendQueueOptions = {
    chatKey: () => string;
    entries: () => readonly ChatEntry[];
    changeMessage: (id: string, changes: Partial<ChatMessageEntryData>) => void;
    editingKey: () => string | null | undefined;
    /** Goes on once a stop that is on its way has arrived, so the journal hears of the stop before the message. */
    afterStop: (goOn: () => void) => void;
    onSend: () => void;
    /** What stands above the box that the viewer has seen, sent with each message. */
    seen?: () => string[];
};

const TOO_LARGE = 413;

/** How long files may take to send, in milliseconds, before only a journal that was away has them sent again. */
const LONG_SEND = 5000;
const FILES_GONE_REASON = translate("chat.frontend.exports.conversation.files_gone");
const FILES_LOST_REASON = translate("chat.frontend.exports.conversation.files_lost");
const TOO_LARGE_REASON = translate("chat.frontend.exports.conversation.too_large");

/** The keys of the messages whose files this page is sending, also for a queue that is closed by now. */
const uploading = new Set<string>();

/** The messages a closed queue still tries to send, which an open one leaves to it. */
const leftBehind = new Set<string>();

/** The open queue of each chat, which shows what a closed one could not send. */
const openQueues = new Map<string, (sent: SentMessage, reason: string | null) => void>();

/** Sends one message at a time and keeps the key and revision across retries and reloads. */
export function useSendQueue({
    chatKey,
    entries,
    changeMessage,
    editingKey,
    afterStop,
    onSend,
    seen = () => [],
}: SendQueueOptions) {
    const { nameOf } = useConversationHost();
    // Read with a refused message, so what the viewer has not seen yet is on the screen beside it.
    const sentOnly = [nameOf("newestEntries"), nameOf("composerTop")];
    const { reportLost } = useLostMessageReport();
    const form = useForm({
        body: "",
        repliesToMessageId: null as string | null,
        files: [] as File[],
    });
    const body = toRef(form, "body");
    const files = toRef(form, "files");

    useOwnFiles(files);
    const pending = ref<PendingMessage | null>(null);
    const refused = shallowRef<RefusedMessage[]>([]);
    const waiting = shallowRef<SentMessage[]>([]);
    const pendingHere = computed(() => (pending.value?.chat === chatKey() ? pending.value : null));
    const refusedHere = computed(() => refused.value.filter(({ sent }) => sent.chat === chatKey()));
    const waitingHere = computed(() => waiting.value.filter((message) => message.chat === chatKey()));
    // Of every chat: messages whose files the browser refused to keep, which a reload of the page loses.
    const lostKeys = shallowReactive(new Set<string>());
    const losesUnsent = computed(() => lostKeys.size > 0);
    const isUploading = ref(false);
    const isSendingAgain = ref(false);
    const isProcessing = computed(() => form.processing);
    const sentPercentage = computed(() => form.progress?.percentage ?? null);
    const newestViewerMessageId = computed(() => entries().findLast((entry) => entry.isByViewer)?.id);
    let sending: SentMessage | null = null;
    let givenBody = "";
    let sentEntryId: string | null = null;
    let isAwaited = false;
    let isPausing = false;
    let isClosed = false;

    openQueues.set(chatKey(), addRefused);
    watch(chatKey, moveQueue);

    watch([chatKey, newestViewerMessageId], ([chat], [chatBefore]) => {
        if (pendingHere.value === null) return;

        // A message that went on its way before another chat was opened may stand in this one by now.
        if (chat === chatBefore || shownIdOf({ ...pendingHere.value, isKept: true }) !== null) forgetPending();
    });
    // A retry that waits goes on, as nothing else sends the message until its chat is opened again.
    onBeforeUnmount(() => {
        isClosed = true;
        leaveQueue(chatKey());

        if (isPausing) [sending, ...waiting.value].forEach((message) => leftBehind.add(message!.key));
    });

    function moveQueue(opened: string, left: string): void {
        leaveQueue(left);
        openQueues.set(opened, addRefused);
    }

    function leaveQueue(chat: string): void {
        if (openQueues.get(chat) === addRefused) openQueues.delete(chat);
    }

    function send(replyTo: ChatReplyData | null, beforeSend: (send: () => void) => void): void {
        const sent: SentMessage = {
            key: newBrowserKey(),
            chat: chatKey(),
            body: body.value,
            files: files.value,
            replyTo,
            seen: seen(),
        };

        beforeSend(() => queueMessage(sent));
        body.value = "";
        files.value = [];
    }

    function resume(): void {
        if (!isAwaited) sendNext();
    }

    function sendingEntry(id: string): SentMessage | undefined {
        return isAwaited && sending !== null && id === sentEntryId ? sending : undefined;
    }

    function lastUnsent(): SentMessage | undefined {
        return waitingHere.value.at(-1) ?? messageOnItsWay() ?? refusedHere.value.at(-1)?.sent;
    }

    function refusedMessage(key: string): SentMessage | undefined {
        return refused.value.find(({ sent }) => sent.key === key)?.sent;
    }

    function messageOnItsWay(): SentMessage | undefined {
        const isHere = sending?.chat === chatKey();

        return sending !== null && isHere && (isAwaited || pending.value !== null) ? sending : undefined;
    }

    function changeUnsent(key: string, body: string): void {
        const change = (message: SentMessage): SentMessage =>
            message.key === key ? { ...message, body, revision: (message.revision ?? 0) + 1, seen: seen() } : message;
        const denied = refusedMessage(key);

        if (waiting.value.some((message) => message.key === key)) {
            waiting.value = waiting.value.map(change);
            waiting.value.filter((message) => message.key === key).forEach((message) => keep(message));
        } else if (denied !== undefined) {
            dropRefused(key);
            queueMessage(change(denied));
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

        const entry = sentEntry();

        if (entry !== undefined && entry.text.trim() !== body.trim()) {
            changeMessage(entry.id, { text: body, isEdited: true });
        }
    }

    function sentEntry(): ChatMessageEntryData | undefined {
        return entries()
            .filter(isMessage)
            .find(({ id }) => id === sentEntryId);
    }

    function sendChanged(sent: SentMessage): void {
        const changed = { ...sent, files: [] };

        keep(changed);
        sendMessage(changed);
    }

    function keep(sent: SentMessage, refusal?: { reason: string | null }): void {
        const hadFiles = sent.files.length > 0;

        keepUnsent({ ...sent, hadFiles, refusal });

        if (hadFiles) void keepFilesOf(sent);
    }

    async function keepFilesOf(sent: SentMessage): Promise<void> {
        const isKept = await keepUnsentFiles(sent, sent.files);
        const isUnsent = unsentMessages(sent.chat).some(({ key }) => key === sent.key);

        if (!isUnsent) forget(sent);
        else if (!isKept) lostKeys.add(sent.key);
    }

    function forget(sent: SentMessage): void {
        lostKeys.delete(sent.key);
        leftBehind.delete(sent.key);
        forgetUnsent(sent);
    }

    function sendAgain(key: string): void {
        const message = refused.value.find(({ sent }) => sent.key === key);

        if (message === undefined) return;

        dropRefused(key);
        queueMessage({ ...message.sent, seen: seen() });
    }

    function dropRefused(key: string): void {
        const message = refusedMessage(key);

        if (message !== undefined) forget(message);

        refused.value = refused.value.filter(({ sent }) => sent.key !== key);
    }

    function queueMessage(sent: SentMessage): void {
        onSend();

        keep(sent);

        // One that is being changed waits for that, also when the change was opened before a reload.
        if (isAwaited || sent.key === editingKey()) waiting.value = [...waiting.value, sent];
        else sendMessage(sent);
    }

    /** Goes on with what was not sent before a reload, in the order it was written; files are read back first. */
    function sendUnsent(): void {
        const unsent = unsentMessages(chatKey());

        if (unsent.some(({ hadFiles }) => hadFiles)) void sendWithFiles(unsent);
        else unsent.forEach((message) => takeUp(message, []));
    }

    async function sendWithFiles(unsent: UnsentMessage[]): Promise<void> {
        const chat = chatKey();
        const kept = await Promise.all(unsent.map((message) => (message.hadFiles ? unsentFiles(message) : [])));

        if (chatKey() === chat) unsent.forEach((message, index) => takeUp(message, kept[index]));
    }

    function takeUp({ hadFiles, refusal, ...message }: UnsentMessage, files: File[]): void {
        if (isKnown(message.key)) return;

        const kept = { ...message, files, isKept: true };
        const areFilesGone = hadFiles === true && files.length === 0;

        if (areFilesGone && message.body.trim() === "") forget(kept);
        else if (areFilesGone) addRefused(kept, FILES_GONE_REASON);
        else if (refusal) addRefused(kept, refusal.reason);
        else queueMessage(kept);
    }

    function isKnown(key: string): boolean {
        return (
            sending?.key === key ||
            uploading.has(key) ||
            leftBehind.has(key) ||
            waiting.value.some((message) => message.key === key) ||
            refused.value.some(({ sent }) => sent.key === key)
        );
    }

    function sendNext(): void {
        const [next, ...others] = waiting.value;

        if (next === undefined || isBeingChanged(next.key)) return;

        waiting.value = others;
        sendMessage(next);
    }

    function sendMessage(sent: SentMessage, attempt = 0): void {
        takeOnItsWay(sent);
        afterStop(() => submit(lastWordsOf(sent), attempt));
    }

    function submit(sent: SentMessage, attempt: number): void {
        let isSettled = false;
        let hasArrived = false;
        let status: number | null = null;
        const startedAt = Date.now();

        if (sent.files.length > 0) {
            uploading.add(sent.key);
            isUploading.value = true;
        }

        form.transform(() => valuesOf(sent)).submit(writeChatMessage(sent.chat), {
            only: sentOnly,
            async: true,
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
                status = response.status;

                if (!passesByItself(response.status)) {
                    isSettled = true;
                    refuse(lastWordsOf(sent), response.status === TOO_LARGE ? TOO_LARGE_REASON : null);
                }

                return false;
            },
            // The queue sends it again, so a press that did not arrive shows no toast.
            onNetworkError: () => false,
            onFinish: () => {
                uploading.delete(sent.key);
                isUploading.value = false;

                const duration = Date.now() - startedAt;
                const hasLongFiles = sent.files.length > 0 && duration >= LONG_SEND && !wasAway(status);

                if (!isSettled && !hasLongFiles && attempt < SEND_AGAIN_PAUSES.length) return sendLater(sent, attempt);

                const last = lastWordsOf(sent);

                isAwaited = false;
                isSendingAgain.value = false;

                if (hasArrived && last.body !== sent.body) return sendChanged(last);
                if (hasArrived) forget(sent);
                if (hasArrived && sent.chat !== chatKey()) pending.value = null;
                if (!isSettled) {
                    refuse(last, hasLongFiles ? FILES_LOST_REASON : null);
                    reportLost(sent.chat, sent.files, duration, status);
                }

                sendNext();
            },
        });
    }

    function takeOnItsWay(sent: SentMessage): void {
        if (sending?.key !== sent.key) sentEntryId = shownIdOf(sent);

        sending = sent;
        givenBody = sent.body;
        isAwaited = true;
        isPausing = false;

        if (sentEntryId !== null) return showOnItsWay(sent);

        pending.value = {
            chat: sent.chat,
            body: sent.body,
            files: sent.files,
            replyTo: sent.replyTo,
        };
    }

    function sendLater(sent: SentMessage, attempt: number): void {
        isPausing = true;
        isSendingAgain.value = true;
        sendAfterPause(attempt, () => {
            if (isBeingChanged(sent.key)) sendLater(sent, attempt);
            else sendMessage(lastWordsOf(sent), attempt + 1);
        });
    }

    function isBeingChanged(key: string): boolean {
        return !isClosed && editingKey() === key;
    }

    function lastWordsOf(sent: SentMessage): SentMessage {
        return sending?.key === sent.key ? sending : sent;
    }

    function shownIdOf({ chat, isKept, body }: Pick<SentMessage, "chat" | "isKept" | "body">): string | null {
        if (chat !== chatKey()) return null;

        const last = entries().findLast(isViewerMessage);

        return isKept === true && last?.text.trim() === body.trim() ? last.id : null;
    }

    function valuesOf(sent: SentMessage): MessageValues {
        return {
            key: sent.key,
            revision: sent.revision ?? 0,
            body: sent.body,
            files: sent.files.map(ownFile),
            repliesToMessageId: sent.replyTo?.id ?? null,
            seen: sent.seen ?? [],
        };
    }

    function refuse(sent: SentMessage, reason: string | null): void {
        keep(sent, { reason });

        pending.value = null;
        addRefused(sent, reason);
    }

    function addRefused(sent: SentMessage, reason: string | null): void {
        // Each refused message stays apart, in the order written, with its own reply and files.
        refused.value = [...refused.value.filter((message) => message.sent.key !== sent.key), { sent, reason }];
        leftBehind.delete(sent.key);

        if (isClosed) openQueues.get(sent.chat)?.(sent, reason);
    }

    function forgetPending(): void {
        if (pending.value === null) return;

        const { files } = pending.value;

        pending.value = null;
        sentEntryId = newestViewerMessageId.value ?? null;
        keepPictures(files, sentEntry()?.attachments ?? []);

        if (sending !== null && sending.body !== givenBody) showOnItsWay(sending);
    }

    return {
        body,
        files,
        pendingHere,
        refusedHere,
        waitingHere,
        losesUnsent,
        isUploading,
        isSendingAgain,
        isProcessing,
        sentPercentage,
        send,
        sendAgain,
        sendUnsent,
        dropRefused,
        refusedMessage,
        sendingEntry,
        lastUnsent,
        changeUnsent,
        resume,
    };
}
