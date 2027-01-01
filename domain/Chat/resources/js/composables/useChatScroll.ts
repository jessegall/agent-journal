import { computed, ref, watch, type Ref } from "vue";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import { useFollowBottom } from "@shared/useFollowBottom";
import { useKeptPlace } from "@shared/useKeptPlace";
import type { ChatEntryListData } from "@generated/types/chat";
import type { ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { useGlidingTurns } from "./useGlidingTurns";
import { useShownMessage } from "./useShownMessage";

type ChatScrollOptions = {
    chatKey: () => string;
    entryWindow: () => ChatEntryListData;
    entries: () => readonly ChatEntry[];
    isAtEnd: Ref<boolean>;
    messageLog: Ref<HTMLElement | null>;
    shownText: () => string;
    joinedIds: Ref<ReadonlySet<string>>;
};

/** The space above a message the chat opens at, in pixels. */
const AIR_ABOVE = 24;

/** Keeps the reader at the chosen message or follows newer turns at the bottom of the chat. */
export function useChatScroll(options: ChatScrollOptions) {
    const { chatKey, entryWindow, entries, isAtEnd, messageLog, shownText, joinedIds } = options;
    const entriesName = useConversationHost().nameOf("entries");
    const hasNews = ref(false);
    const { isFollowing, followAgain, standAt } = useFollowBottom(messageLog, shownText, { followsWhenAway: false });
    const { positionBefore } = useGlidingTurns(messageLog, shownText, isFollowing);
    const { litId, showMessage, showNamed, forgetNamed } = useShownMessage(
        chatKey,
        scrollToMessage,
        () => entryWindow().openedAtKey,
    );

    const toNewestLabel = computed(() =>
        hasNews.value
            ? translate("chat.frontend.exports.conversation.new_messages")
            : translate("chat.frontend.exports.conversation.to_newest"),
    );

    watch(() => entries().at(-1)?.id, noteNews);
    watch(isFollowing, forgetNews);

    useKeptPlace(messageLog, {
        rows: "[data-turn]",
        content: () => [entries(), joinedIds.value],
        isFollowing,
    });

    function standAtNewest(): void {
        if (showNamed()) return;

        const { openedAtKey } = entryWindow();
        const opened = openedAtKey === null ? null : document.getElementById(`message-${openedAtKey}`);

        standAt(opened === null ? (messageLog.value?.scrollHeight ?? 0) : topOf(opened));
    }

    /** How far the list scrolls to show the message at its top, with some air above it. */
    function topOf(message: HTMLElement): number {
        const list = messageLog.value;

        if (list === null) return 0;

        const distance = message.getBoundingClientRect().top - list.getBoundingClientRect().top;

        return Math.max(0, list.scrollTop + distance - AIR_ABOVE);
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
        const isAdded = entries().some(({ id }) => id === before);

        hasNews.value ||= isAdded && !isFollowing.value;
    }

    function forgetNews(): void {
        hasNews.value = false;
    }

    function goToNewest(): void {
        forgetNamed(() => {
            if (isAtEnd.value) return void followAgain();

            reloadProps({
                only: [entriesName],
                reset: [entriesName],
                preserveUrl: true,
                onSuccess: () => void followAgain(),
            });
        });
    }

    function scrollToMessage(id: string): boolean {
        const message = document.getElementById(`message-${id}`);

        if (message === null) return false;

        const isTallerThanList = message.offsetHeight > (messageLog.value?.clientHeight ?? 0);

        message.scrollIntoView({ block: isTallerThanList ? "start" : "center" });
        standAt(messageLog.value?.scrollTop ?? 0);

        // The search keeps the focus: whoever types goes on typing, and Enter goes to the next one.
        if (!document.activeElement?.closest("[data-chat-search]")) message.focus({ preventScroll: true });

        return true;
    }

    function fadeWhereItStands(line: Element): void {
        if (!(line instanceof HTMLElement)) return;

        const isWrittenOut = line.querySelector("[data-chat-reply]") !== null;

        line.hidden = isWrittenOut;
        line.style.top = `${positionBefore(line)}px`;
    }

    return {
        isFollowing,
        followAgain,
        standAtNewest,
        goToNewest,
        forgetNamed,
        followReplyLine,
        showMessage,
        litId,
        toNewestLabel,
        fadeWhereItStands,
    };
}
