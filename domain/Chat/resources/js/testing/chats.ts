import type { ChatTabData, OpenChatData } from "@generated/types/chat";

/** A chat's tab as the server sends it, with only what a test cares about given. */
export function chatTab(given: Partial<ChatTabData> = {}): ChatTabData {
    return {
        key: "a",
        label: "Talk",
        href: "/chats/a",
        closeUrl: "/chats/a/close",
        moveUrl: null,
        count: 0,
        isWaiting: false,
        displayStatus: null,
        isPinned: false,
        openedRank: 0,
        agent: null,
        contextMenu: null,
        position: null,
        lastWrittenAt: null,
        isNaming: false,
        ...given,
    };
}

/** A chat that is open beside another as the server sends it, with only what a test cares about given. */
export function openChat(given: Partial<OpenChatData> = {}): OpenChatData {
    return {
        key: "a",
        label: "Talk",
        count: 0,
        newWords: null,
        agent: null,
        contextMenu: null,
        isNaming: false,
        ...given,
    };
}
