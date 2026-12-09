import type { FormDataConvertible } from "@inertiajs/core";
import { reactive, ref } from "vue";
import type { ChatEntryData } from "@generated/types/chat";
import { onInboxAccessEnded } from "@shared/inboxAccess";
import { keyedPost } from "@shared/keyedPost";
import { onPurge } from "@shared/protectedView";
import { newRequestId } from "@shared/requestId";
import { send as sendRoute } from "@generated/routes/chat";
import { useMessageDrafts } from "./useMessageDrafts";

/**
 * Where one send or reply the user made stands on this screen: sending while its request is out, confirmed once the
 * server took it, uncertain while the conversation is read again after an answer that never came, and unknown when
 * that read did not show it. A refused send leaves the conversation and is offered to restore or discard.
 */
export type IntentStatus = "sending" | "confirmed" | "uncertain" | "unknown";

export const UNKNOWN_OUTCOME_TEXT = "We couldn't confirm whether this was sent.";

export type ConversationIntent = {
    key: string;
    kind: "send" | "reply";
    body: Record<string, FormDataConvertible>;
    text: string;
    replyToId: string | null;
    status: IntentStatus;
    refusal: string | null;
    isTransportOpen: boolean;
    messageId: string | null;
};

/**
 * A row the conversation shows: an entry the server returned, or the user's own send still settling.
 */
export type ConversationItem = { kind: "entry"; entry: ChatEntryData } | { kind: "intent"; intent: ConversationIntent };

type SendDraft = {
    draftKey: string;
    text: string;
    agent: string | null;
    expectedSessionId: string | null;
    inboxId: string;
    // The files attached in the composer, sent with the text; a send without any carries none.
    attachments?: File[];
    editorSaveVersion?: number;
};

/**
 * What a send posts: the text, whom and where it goes to, and its attached files only when there are any, so a send
 * without files posts the same fields it always did.
 */
function sentFieldsOf(draft: SendDraft): Record<string, FormDataConvertible> {
    const attachments = draft.attachments ?? [];

    return {
        body: draft.text,
        agent: draft.agent,
        expectedSessionId: draft.expectedSessionId,
        inboxId: draft.inboxId,
        ...(attachments.length > 0 ? { attachments } : {}),
        ...(draft.editorSaveVersion === undefined ? {} : { editorSaveVersion: draft.editorSaveVersion }),
    };
}

/**
 * What a reply names of the message it answers: its id, its number in the inbox and its text.
 */
export type ReplyTarget = { id: string; number: number; body: string };

/**
 * The owners of the conversations open in this tab, one per draft scope (user and chat inbox), so Home and Chat share
 * it.
 */
const owners = new Map<string, ReturnType<typeof createOwner>>();

function createOwner(draftKey: string) {
    const drafts = useMessageDrafts();
    const intents = reactive<ConversationIntent[]>([]);
    const refusals = reactive(new Map<string, string>());
    const renderKeys = reactive(new Map<string, string>());

    /**
     * What a screen reader receives next about the sends: Sending, Sent, or why one was refused, once each.
     */
    const announcement = ref("");
    // Why the last send was refused, shown beside the composer it was put back into until the next send begins.
    const lastRefusal = ref<string | null>(null);
    // Set once the chat is lost: every late answer of a request sent before is ignored, and nothing is sent again.
    let isPurged = false;
    const userId = draftKey.split("/")[0];

    onPurge(() => {
        intents.splice(0, intents.length);
        drafts.purgeUser(userId);
    });

    function begin(
        type: "send" | "reply",
        text: string,
        replyToId: string | null,
        body: Record<string, FormDataConvertible>,
    ) {
        const key = newRequestId();
        lastRefusal.value = null;
        drafts.recordRecovery({ intentKey: key, draftKey, text, replyToId });
        drafts.clearSent(draftKey, text);
        const intent: ConversationIntent = {
            key,
            kind: type,
            body,
            text,
            replyToId,
            status: "sending",
            refusal: null,
            isTransportOpen: true,
            messageId: null,
        };
        intents.push(intent);
        announcement.value = "Sending";

        return intents[intents.length - 1];
    }

    /**
     * Starts a send of the draft: its key, its recovery entry, the cleared draft and a Sending row, at once.
     */
    function beginSend(draft: SendDraft): ConversationIntent {
        return begin("send", draft.text, null, sentFieldsOf(draft));
    }

    /**
     * Starts a reply to the message, in the chat it was posted in: a send that names the message's number.
     */
    function beginReply(draft: SendDraft, original: ReplyTarget): ConversationIntent {
        return begin("reply", draft.text, original.id, {
            ...sentFieldsOf(draft),
            targetMessageNumber: original.number,
        });
    }

    /**
     * The server refused the send: it leaves the conversation, keeping the reason for the composer.
     */
    function refuse(intent: ConversationIntent, refusal: string | null): void {
        intent.refusal = refusal;

        if (isPurged) {
            return;
        }

        const index = intents.indexOf(intent);

        if (index >= 0) {
            intents.splice(index, 1);
        }

        const reason = refusal ?? "The message was not sent.";
        refusals.set(intent.key, reason);
        lastRefusal.value = reason;
        announcement.value = `Not sent: ${reason}`;
        drafts.restoreOrOffer(intent.key);
    }

    /**
     * Puts a refused send's text back into the composer, after what is typed there now.
     */
    function restore(intentKey: string): void {
        const entry = drafts.recoveryEntries(draftKey).find((recovery) => recovery.intentKey === intentKey);

        if (entry === undefined) {
            return;
        }

        const typed = drafts.read(draftKey);
        drafts.write(draftKey, typed === "" ? entry.text : `${typed}\n\n${entry.text}`);
        discardRecovery(intentKey);
    }

    function discardRecovery(intentKey: string): void {
        drafts.discard(intentKey);
        refusals.delete(intentKey);
    }

    /**
     * Why a send was refused, when this tab received it; after a reload only that it was not sent.
     */
    function refusalOf(intentKey: string): string {
        return refusals.get(intentKey) ?? "The message was not sent.";
    }

    /**
     * Sends the intention through Inertia under its request key, reading back only the conversation's own prop, with
     * no optimistic update, so reads that other tabs' rows cause keep arriving while it is out. A refusal comes back
     * as errors; an answer that never came is settled by reading the conversation again.
     */
    function submit(intent: ConversationIntent, conversationKey: string): void {
        if (isPurged) {
            return;
        }

        keyedPost(
            sendRoute().url,
            intent.body,
            intent.key,
            {
                onAccepted: (flash) => confirmBy(intent, flash.chatSendReceipt),
                onRefused: (reason) => refuse(intent, reason),
                onUncertain: () => confirmByRead(intent),
                onFinish: () => finishTransport(intent),
            },
            [conversationKey],
        );
    }

    function confirmBy(intent: ConversationIntent, receipt: unknown): void {
        if (isPurged || intent.status !== "sending") return;

        if (typeof receipt !== "object" || receipt === null || !("key" in receipt)
            || receipt.key !== intent.key || !("messageId" in receipt) || typeof receipt.messageId !== "string") {
            confirmByRead(intent);
            return;
        }

        intent.status = "confirmed";
        intent.messageId = receipt.messageId;
        renderKeys.set(receipt.messageId, intent.key);
        announcement.value = "Sent";
    }

    function confirmByRead(intent: ConversationIntent): void {
        if (!isPurged && intent.status !== "confirmed") intent.status = "unknown";
    }

    function confirmAgain(intent: ConversationIntent): void {
        confirmByRead(intent);
    }

    /**
     * Sends an intention left unknown again under its own request key, so the server answers the message it already
     * made rather than posting a second one.
     */
    function retry(intent: ConversationIntent, conversationKey: string): void {
        if (reopenTransport(intent)) {
            submit(intent, conversationKey);
        }
    }

    /**
     * The request is over, whatever it answered: the composer may send again, and a confirmation stays.
     */
    function finishTransport(intent: ConversationIntent): void {
        intent.isTransportOpen = false;
    }

    function hasArrived(intent: ConversationIntent, ids: ReadonlySet<string>): boolean {
        return intent.messageId !== null && ids.has(intent.messageId);
    }

    function messageIds(entries: ChatEntryData[]): Set<string> {
        return new Set(entries.flatMap((entry) => entry.message === undefined ? [] : [entry.message.id]));
    }

    function items(entries: ChatEntryData[]): ConversationItem[] {
        const ids = messageIds(entries);

        return [
            ...entries.map((entry): ConversationItem => ({ kind: "entry", entry })),
            ...intents
                .filter((intent) => !hasArrived(intent, ids))
                .map((intent): ConversationItem => ({ kind: "intent", intent })),
        ];
    }

    function settle(entries: ChatEntryData[]): void {
        const ids = messageIds(entries);

        for (const intent of intents.filter((pending) => hasArrived(pending, ids))) {
            intents.splice(intents.indexOf(intent), 1);
            drafts.confirm(intent.key);
        }
    }

    function confirmedIds(): string[] {
        return intents.flatMap((intent) => intent.messageId === null ? [] : [intent.messageId]);
    }

    function renderKey(entry: ChatEntryData): string {
        if (entry.message === undefined) return entry.id;
        return renderKeys.get(entry.message.id) ?? entry.id;
    }

    /**
     * Whether a request of this conversation is still out.
     */
    function isSending(): boolean {
        return intents.some((intent) => intent.isTransportOpen);
    }

    /**
     * Forgets every send of a chat this tab lost; their late answers change nothing.
     */
    function purge(): void {
        isPurged = true;
        intents.splice(0, intents.length);
        refusals.clear();
        renderKeys.clear();
    }

    return {
        intents,
        purge,
        beginSend,
        beginReply,
        submit,
        confirmAgain,
        retry,
        finishTransport,
        rows: items,
        settle,
        confirmedIds,
        renderKey,
        isSending,
        announcement,
        lastRefusal,
        // A send still out in this tab is no failure: only a refused one, or one left from before a reload, is offered.
        recoveryEntries: () =>
            drafts.recoveryEntries(draftKey).filter((entry) => !intents.some((intent) => intent.key === entry.intentKey)),
        restore,
        discardRecovery,
        refusalOf,
    };
}

export type ConversationIntents = ReturnType<typeof createOwner>;

// A chat this tab lost takes its sends, its drafts and its recoveries with it.
onInboxAccessEnded((inboxId) => {
    for (const [key, owner] of [...owners]) {
        if (!key.endsWith(`/${inboxId}`)) {
            continue;
        }

        owner.purge();
        owners.delete(key);
    }

    useMessageDrafts().purgeChat(inboxId);
});

/**
 * The one owner of the user's sends in one chat, the same on Home and on Chat's own page.
 */
export function useConversationIntents(draftKey: string): ConversationIntents {
    const known = owners.get(draftKey);

    if (known !== undefined) {
        return known;
    }

    const owner = createOwner(draftKey);
    owners.set(draftKey, owner);

    return owner;
}

/**
 * Opens the send's transport again for a retry, answering false when a request of it is still out.
 */
function reopenTransport(intent: ConversationIntent): boolean {
    if (intent.isTransportOpen) {
        return false;
    }

    intent.status = "sending";
    intent.isTransportOpen = true;

    return true;
}
