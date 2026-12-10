// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { computed, reactive } from "vue";
import type { ChatMembersData, ConversationHeaderData } from "@generated/types/chat";

type Reload = { only: string[] };

const reloads: Reload[] = [];
const pageProps = reactive<Record<string, unknown>>({});

vi.mock("@inertiajs/vue3", () => ({
    useProp: (name: string) => ({ value: computed(() => pageProps[name]) }),
    router: { reload: (options: Reload) => reloads.push(options) },
}));

const { useChatWindow } = await import("./useChatWindow");

const header = {
    selectedAgents: [],
    selectedAgentId: "agent-1",
    selectedInboxId: "inbox-1",
    sessionId: null,
    label: "Chat",
    viewer: "user:owner",
    canCreateChats: false,
} as unknown as ConversationHeaderData;

function readProps(prefix: string, unreadCount: number): void {
    pageProps[`${prefix}Members`] = { participants: [], canEditParticipants: false, capabilities: {} } as unknown as ChatMembersData;
    pageProps[`${prefix}UnreadCount`] = unreadCount;
    pageProps[`${prefix}RunningCommand`] = null;
    pageProps[`${prefix}DebugLines`] = undefined;
}

const editorNames = {
    members: "editorMembers",
    unreadCount: "editorUnreadCount",
    runningCommand: "editorRunningCommand",
    debugLines: "editorDebugLines",
};

describe("useChatWindow", () => {
    beforeEach(() => {
        reloads.length = 0;
        readProps("editor", 0);
        pageProps.members = { participants: [], canEditParticipants: false, capabilities: {} };
        pageProps.unreadCount = 5;
        pageProps.runningCommand = null;
        pageProps.debugLines = undefined;
    });

    it("puts the header and the parts the chat's own props answered into one window", () => {
        const { chat } = useChatWindow(() => header);

        expect(chat.value?.conversation?.unreadCount).toBe(5);
        expect(chat.value?.conversation?.inboxId).toBe("inbox-1");
    });

    it("shows no conversation until the unread count was read", () => {
        pageProps.unreadCount = undefined;
        const { chat } = useChatWindow(() => header);

        expect(chat.value?.conversation).toBeUndefined();
    });

    it("reads two chats of one page independently by the names each is given", () => {
        pageProps.editorUnreadCount = 2;
        const page = useChatWindow(() => header);
        const editor = useChatWindow(() => header, editorNames);

        expect(page.chat.value?.conversation?.unreadCount).toBe(5);
        expect(editor.chat.value?.conversation?.unreadCount).toBe(2);

        pageProps.editorUnreadCount = 3;

        expect(page.chat.value?.conversation?.unreadCount).toBe(5);
        expect(editor.chat.value?.conversation?.unreadCount).toBe(3);
    });

    it("asks for the diagnostics of its own chat alone", () => {
        useChatWindow(() => header, editorNames).showDiagnostics();

        expect(reloads).toEqual([{ only: ["editorDebugLines"] }]);
    });

    it("has no window while its header is not read", () => {
        const { chat } = useChatWindow(() => undefined);

        expect(chat.value).toBeUndefined();
    });
});
