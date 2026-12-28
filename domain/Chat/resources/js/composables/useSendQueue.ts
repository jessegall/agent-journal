import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowRef, toRef, watch } from "vue";
import { translate } from "@shared/translate";
import { store as writeChatMessage } from "@generated/routes/chats/messages";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import { isMessage, isViewerMessage, type ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { forgetUnsent, keepUnsent, newMessageKey, unsentMessages } from "../outbox";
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

type SendQueueOptions = {
    chatKey: () => string;
    entries: () => readonly ChatEntry[];
    changeMessage: (id: string, changes: Partial<ChatMessageEntryData>) => void;
    editingKey: () => string | null | undefined;
    hasReply: () => boolean;
    /** Goes on once a stop that is on its way has arrived, so the journal hears of the stop before the message. */
    afterStop: (goOn: () => void) => void;
    onSend: () => void;
};

const SERVER_FAULT = 500;
const RETRY_DELAYS = [1000, 3000, 8000];
const TOO_LARGE = 413;

/** How long files may take to send, in milliseconds, before they are no longer sent again without a word. */
const LONG_SEND = 5000;
const FILES_GONE_REASON = translate("chat.frontend.exports.conversation.files_gone");
const FILES_LOST_REASON = translate("chat.frontend.exports.conversation.files_lost");
const TOO_LARGE_REASON = translate("chat.frontend.exports.conversation.too_large");

/** The keys of the messages whose files this page is sending, also for a queue that is closed by now. */
const uploading = new Set<string>();

/** Sends one message at a time and keeps the key and revision across retries and reloads. */
export function useSendQueue({
    chatKey,
    entries,
    changeMessage,
    editingKey,
    hasReply,
    afterStop,
    onSend,
}: SendQueueOptions) {
    const { isWindow, nameOf } = useConversationHost();
    const { reportLost } = useLostMessageReport();
    const form = useForm({
        body: "",
        repliesToMessageId: null as string | null,
        files: [] as File[],
    });
    const body = toRef(form, "body");
    const files = toRef(form, "files");
    const pending = ref<PendingMessage | null>(null);
    const refused = shallowRef<RefusedMessage[]>([]);
    const waiting = shallowRef<SentMessage[]>([]);
    const pendingHere = computed(() => (pending.value?.chat === chatKey() ? pending.value : null));
    const refusedHere = computed(() => refused.value.filter(({ sent }) => sent.chat === chatKey()));
    const waitingHere = computed(() => waiting.value.filter((message) => message.chat === chatKey()));
    // Of every chat, as a reload of the page loses them all.
    const holdsUnsent = computed(() => waiting.value.length + refused.value.length > 0 || pending.value !== null);
    const isProcessing = computed(() => form.processing);
    const sentPercentage = computed(() => form.progress?.percentage ?? null);
    const newestViewerMessageId = computed(() => entries().findLast((entry) => entry.isByViewer)?.id);
    let sending: SentMessage | null = null;
    let givenBody = "";
    let sentEntryId: string | null = null;
    let isAwaited = false;
    let retryTimer: number | null = null;

    watch([chatKey, newestViewerMessageId], ([chat], [chatBefore]) => {
        if (pendingHere.value === null) return;

        // A message that went on its way before another chat was opened may stand in this one by now.
        if (chat === chatBefore || shownIdOf({ ...pendingHere.value, isKept: true }) !== null) forgetPending();
    });
    onBeforeUnmount(() => {
        if (retryTimer !== null) window.clearTimeout(retryTimer);
    });

    function send(replyTo: ChatReplyData | null, beforeSend: (send: () => void) => void): void {
        const sent: SentMessage = {
            key: newMessageKey(),
            chat: chatKey(),
            body: body.value,
            files: files.value,
            replyTo,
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
            message.key === key ? { ...message, body, revision: (message.revision ?? 0) + 1 } : message;
        const denied = refusedMessage(key);

        if (waiting.value.some((message) => message.key === key)) {
            waiting.value = waiting.value.map(change);
            waiting.value.filter((message) => message.key === key).forEach(keep);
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

    function keep(sent: SentMessage): void {
        const hadFiles = sent.files.length > 0;

        // A reload keeps no files, so a message without words leaves nothing to keep.
        if (!hadFiles || sent.body.trim() !== "") keepUnsent({ ...sent, hadFiles });
    }

    function sendAgain(key: string): void {
        const message = refused.value.find(({ sent }) => sent.key === key);

        if (message === undefined) return;

        dropRefused(key);
        queueMessage(message.sent);
    }

    function dropRefused(key: string): void {
        const message = refusedMessage(key);

        if (message !== undefined) forgetUnsent(message);

        refused.value = refused.value.filter(({ sent }) => sent.key !== key);
    }

    function queueMessage(sent: SentMessage): void {
        onSend();

        keep(sent);

        if (isAwaited) waiting.value = [...waiting.value, sent];
        else sendMessage(sent);
    }

    function sendUnsent(): void {
        const known = new Set([
            sending?.key,
            ...waiting.value.map(({ key }) => key),
            ...refused.value.map(({ sent }) => sent.key),
            ...uploading,
        ]);

        for (const { hadFiles, ...message } of unsentMessages(chatKey())) {
            if (known.has(message.key)) continue;

            const kept = { ...message, files: [], isKept: true };

            if (hadFiles) addRefused(kept, FILES_GONE_REASON);
            else queueMessage(kept);
        }
    }

    function sendNext(): void {
        const [next, ...others] = waiting.value;

        if (next === undefined || next.key === editingKey()) return;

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

        if (sent.files.length > 0) uploading.add(sent.key);

        form.transform(() => valuesOf(sent)).submit(writeChatMessage(sent.chat), {
            only: isWindow ? [nameOf("newestEntries")] : [],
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

                if (response.status < SERVER_FAULT) {
                    isSettled = true;
                    refuse(lastWordsOf(sent), response.status === TOO_LARGE ? TOO_LARGE_REASON : null);
                }

                return false;
            },
            onFinish: () => {
                uploading.delete(sent.key);

                const duration = Date.now() - startedAt;
                const hasLongFiles = sent.files.length > 0 && duration >= LONG_SEND;

                if (!isSettled && !hasLongFiles && attempt < RETRY_DELAYS.length) return sendLater(sent, attempt);

                const last = lastWordsOf(sent);

                isAwaited = false;

                if (hasArrived && last.body !== sent.body) return sendChanged(last);
                if (hasArrived) forgetUnsent(sent);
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
        retryTimer = null;

        if (sentEntryId !== null) return showOnItsWay(sent);

        pending.value = {
            chat: sent.chat,
            body: sent.body,
            files: sent.files,
            replyTo: sent.replyTo,
            isUnderReply: hasReply(),
        };
    }

    function sendLater(sent: SentMessage, attempt: number): void {
        retryTimer = window.setTimeout(() => {
            if (editingKey() === sent.key) sendLater(sent, attempt);
            else sendMessage(lastWordsOf(sent), attempt + 1);
        }, RETRY_DELAYS[attempt]);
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
            files: sent.files,
            repliesToMessageId: sent.replyTo?.id ?? null,
        };
    }

    function refuse(sent: SentMessage, reason: string | null): void {
        // Its files are only in this page, so its words stay stored until the user decides about it.
        if (sent.files.length === 0) forgetUnsent(sent);

        pending.value = null;
        addRefused(sent, reason);
    }

    function addRefused(sent: SentMessage, reason: string | null): void {
        // Each refused message stays apart, in the order written, with its own reply and files.
        refused.value = [...refused.value.filter((message) => message.sent.key !== sent.key), { sent, reason }];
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
        holdsUnsent,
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
