// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import type { ChatEntryData } from "@generated/types/chat";
import type { ChatWindow } from "../../../composables/useChatWindow";
import { notifyRunningCommand, type RunningCommandData } from "@shared/runningCommands";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

const revealedProps = ref(new Set<string>());
const cleanups: Array<() => void> = [];
const reads: Array<Record<string, unknown>> = [];
const readSelections: Array<string[] | undefined> = [];
const messageSources = vi.hoisted((): unknown[] => []);

vi.mock("./AgentsAtWorkButton.vue", () => ({ default: { template: "<div />" } }));
vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href?.url ?? href"><slot /></a>' },
    usePage: () => ({ props: { viewer: { type: "owner", id: "user-1", canShare: true }, drivers: [] } }),
    router: {
        on: vi.fn(() => () => undefined),
        post: (_url: string, body: Record<string, unknown>, options: { only?: string[]; onFinish?: () => void }) => {
            reads.push(body);
            readSelections.push(options.only);
            options.onFinish?.();
        },
    },
}));
vi.mock("@shared/notifications", () => ({
    LEASE_MILLISECONDS: 30_000,
    useNotifications: () => ({}),
}));
vi.mock("@shared/protectedView", () => ({
    isRevealed: (prop: string) => revealedProps.value.has(prop),
    onPurge: (cleanup: () => void) => {
        cleanups.push(cleanup);

        return () => undefined;
    },
}));
vi.mock("@generated/routes/chat", () => ({
    read: () => ({ url: "/chat/messages/read" }),
    newChat: () => ({ url: "/chat/new" }),
}));
vi.mock("../../../composables/useConversationIntents", () => ({
    useConversationIntents: () => ({
        confirmedIds: () => [],
        rows: (entries: unknown[]) => entries.map((entry) => ({ kind: "entry", entry })),
        settle: () => undefined,
        recoveryEntries: () => [],
        refusalOf: () => "",
        announcement: { value: "" },
    }),
}));
// The timeline's entries come with the conversation here, so the test watches only when the pane reads what it shows.
vi.mock("../../../composables/useChatTimeline", async () => {
    const { computed, ref } = await import("vue");

    return {
        useChatTimeline: (
            conversation: { value?: { entries?: { message: { id: string; isReadByViewer: boolean } }[] } },
            ...rest: unknown[]
        ) => {
            messageSources.push(rest.at(-1));

            return {
                entries: computed(() => conversation.value?.entries ?? []),
                scope: ref({ history: "chatHistory_test", dock: "dockCards_test" }),
                scroller: ref(null),
                ready: ref(true),
                parameters: ref({}),
                arrivals: ref([]),
                receiptIds: ref([]),
                readReceipts: ref([]),
                failed: ref(false),
                anchored: ref(false),
                restore: ref(undefined),
                showingNewer: ref(false),
                accessEnded: ref(false),
            };
        },
    };
});
vi.mock("./MessageList.vue", () => ({
    default: { name: "MessageList", template: '<ol aria-label="Messages" />' },
}));
vi.mock("./DockStack.vue", () => ({ default: { template: "<div />" } }));
vi.mock("./Composer.vue", () => ({
    default: { name: "Composer", template: '<form aria-label="Composer"><textarea /></form>' },
}));
vi.mock("./ConversationMenu.vue", () => ({
    default: { name: "ConversationMenu", template: "<div />" },
}));
vi.mock("./AgentMenu.vue", () => ({
    default: { name: "AgentMenu", props: ["agent"], template: '<div><slot name="trigger" /></div>' },
}));
vi.mock("./AgentSessionActions.vue", () => ({
    default: { template: "<div />" },
}));

const { default: ChatPane } = await import("../ChatPane.vue");
const { router } = await import("@inertiajs/vue3");

function liveHandler(): (event: { detail: { props: string[] } }) => void {
    const live = vi.mocked(router.on).mock.calls.filter(([name]) => name === "live").at(-1);

    return live?.[1] as (event: { detail: { props: string[] } }) => void;
}

function chatWith(
    inboxId: string,
    runningCommand: RunningCommandData | undefined = undefined,
    hasEntries = true,
) {
    const messageId = `${inboxId}-unread`;

    const chat = {
        selectedAgents: [chatAgent("agent-1", "Main agent", { status: chatAgentStatus("working", "Working") })],
        selectedAgentId: "agent-1",
        canCreateChats: false,
        sessionId: null,
        label: "Main agent",
        viewer: "user:user-1",
        conversation: {
            inboxId,
            label: "Main agent",
            agentId: "agent-1",
            viewer: "user:user-1",
            participants: [],
            canEditParticipants: false,
            capabilities: {
                canAdd: false,
                canRemove: false,
                canTransfer: false,
                canLeave: true,
                canClose: false,
            },
            sessionId: null,
            unreadCount: hasEntries ? 1 : 0,
            runningCommand,
            debugLines: [],
            entries: hasEntries
                ? [
                      {
                          id: messageId,
                          type: "message",
                          groupNumber: 1,
                          author: "agent:agent-1",
                          authorType: "agent",
                          authorLabel: "Main agent",
                          createdAt: "2026-11-28T10:00:00Z",
                          message: {
                              id: messageId,
                              number: 1,
                              body: "Ready",
                              bodyHtml: "<p>Ready</p>",
                              isReadByViewer: false,
                              delivery: "sent",
                              deliveryFailure: null,
                              driverKey: null,
                              attachments: [],
                          },
                      },
                  ] as ChatEntryData[]
                : [],
        },
    } satisfies ChatWindow & { conversation: { entries: ChatEntryData[] } };

    return chat;
}

function mountPane(inboxId = "conversation-1", runningCommand: RunningCommandData | undefined = undefined) {
    return mount(ChatPane, {
        props: {
            chat: chatWith(inboxId, runningCommand),
            protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
        },
    });
}

function runningLine(line: string, changedAt: string): RunningCommandData {
    return { agentId: "agent-1", line, isRunning: true, changedAt };
}

// A pane left mounted would answer the next test's reveal too.
enableAutoUnmount(afterEach);

describe("ChatPane", () => {
    it("reads its messages again when the chat's messages change, and not when the whole chat is read again", () => {
        mountPane();
        const changes = messageSources.at(-1) as () => number;
        const live = liveHandler();

        live({ detail: { props: ["chat", "subagents", "thinking"] } });
        const afterChatReload = changes();
        live({ detail: { props: ["latestChatMessageId"] } });

        expect([afterChatReload, changes()]).toEqual([0, 1]);
    });

    beforeEach(() => {
        revealedProps.value = new Set();
        reads.length = 0;
        readSelections.length = 0;
    });

    it("shows no members or add-someone button while group chats are hidden", async () => {
        const pane = mountPane();
        await flushPromises();

        expect(pane.find('[aria-label="Who is in this chat"]').exists()).toBe(false);
        expect(pane.find('[aria-label="Add someone to this chat"]').exists()).toBe(false);
    });

    it("keeps the conversation hidden and reads nothing until a read that included its prop answered", async () => {
        const pane = mountPane();

        const skeleton = pane.get("[data-chat-skeleton]");
        expect(skeleton.find('[data-chat-skeleton-message="incoming"]').exists()).toBe(true);
        expect(skeleton.find('[data-chat-skeleton-message="outgoing"]').exists()).toBe(true);
        expect(skeleton.find("[data-chat-skeleton-composer]").exists()).toBe(true);
        expect(skeleton.find("[data-chat-skeleton-agent]").exists()).toBe(true);
        expect(pane.find('[aria-label="Messages"]').exists()).toBe(false);
        expect(pane.find('[aria-label="Composer"]').exists()).toBe(false);
        revealedProps.value = new Set(["navigationCounts"]);
        await flushPromises();
        expect(pane.find('[aria-label="Messages"]').exists()).toBe(false);
        expect(reads).toEqual([]);
    });

    it("waits for visibility before marking a revealed message as read", async () => {
        const pane = mountPane();

        revealedProps.value = new Set(["window_chat_conversation"]);
        await flushPromises();
        expect(pane.find('[aria-label="Messages"]').exists()).toBe(true);
        expect(pane.find("[data-chat-skeleton]").exists()).toBe(false);
        expect(reads).toHaveLength(0);
        pane.findComponent({ name: "MessageList" }).vm.$emit("seen", ["conversation-1-unread"]);
        expect(reads).toHaveLength(1);

        revealedProps.value = new Set();
        await flushPromises();
        revealedProps.value = new Set(["window_chat_conversation"]);
        await flushPromises();

        expect(reads).toHaveLength(1);
    });

    it("marks messages read by reading only the unread count again", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();

        pane.findComponent({ name: "MessageList" }).vm.$emit("seen", ["conversation-1-unread"]);

        expect(readSelections.at(-1)).toEqual(["unreadCount"]);
    });

    it("reads again when the user opens another conversation", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();

        pane.findComponent({ name: "MessageList" }).vm.$emit("seen", ["conversation-1-unread"]);
        await pane.setProps({ chat: chatWith("conversation-2") });
        pane.findComponent({ name: "MessageList" }).vm.$emit("seen", ["conversation-2-unread"]);

        expect(reads.map((read) => read.messageIds)).toEqual([["conversation-1-unread"], ["conversation-2-unread"]]);
    });

    it("leaves a lost connection to the shell's reconnect bar and shows no reconnect line of its own", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();

        expect(pane.findAll("button").map((button) => button.text())).not.toContain("Reconnect");
        expect(
            pane
                .findAll("[role='status']")
                .map((status) => status.text())
                .join(" "),
        ).not.toContain("Disconnected");
    });

    it("shows the agent's running command under the composer from the page's seed", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane("conversation-1", runningLine("Bash npm test", "2026-11-28T10:00:00.000000Z"));
        await flushPromises();

        const line = pane.get("[data-running-line]");
        expect(line.text()).toBe("Bash npm test");
        expect(
            line.element.compareDocumentPosition(pane.get('[aria-label="Composer"]').element) &
                Node.DOCUMENT_POSITION_PRECEDING,
        ).toBeTruthy();
    });

    it("follows a pushed command with no read, and forgets it in another chat", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();
        const readsBefore = reads.length;

        notifyRunningCommand(runningLine("Bash npm run build", "2026-11-28T10:00:05.000000Z"));
        await flushPromises();
        expect(pane.get("[data-running-line]").text()).toBe("Bash npm run build");
        expect(reads).toHaveLength(readsBefore);

        await pane.setProps({ chat: chatWith("conversation-2") });
        expect(pane.find("[data-running-line]").exists()).toBe(false);
    });

    it("shows the idle word when the agent has no command", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();

        expect(pane.find("[data-running-line]").exists()).toBe(false);
        expect(pane.get("[data-running-idle]").text()).toBe("Working");
    });
    it("centers the composer with only the agent menu under it while the chat holds no message, and puts it at the bottom once it does", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const mountWith = (hasEntries: boolean) =>
            mount(ChatPane, {
                props: {
                    chat: chatWith("conversation-1", undefined, hasEntries),
                    protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
                },
            });

        const empty = mountWith(false);
        await flushPromises();
        expect(empty.get("[data-agent-row]").classes()).toContain("mb-auto");
        expect(empty.find('[aria-label="Messages"]').exists()).toBe(false);
        expect(empty.find("[data-running-strip]").exists()).toBe(false);

        const talking = mountWith(true);
        await flushPromises();
        expect(talking.get("[data-agent-row]").classes()).not.toContain("mb-auto");
    });

    it("shows No chats yet with Start a new chat when there is no conversation", async () => {
        const pane = mount(ChatPane, {
            props: {
                chat: { ...chatWith("conversation-1"), conversation: undefined },
                protectedProp: "chat",
                unreadProp: "unreadCount",
            },
        });
        await flushPromises();

        expect(pane.find("[data-no-chats]").exists()).toBe(true);
        expect(pane.get("[data-start-new-chat]").attributes("href")).toBe("/chat/new");
    });

    it("shows No accounts yet with the account wizard in place of the conversation while no account is signed in", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mount(ChatPane, {
            props: {
                chat: { ...chatWith("conversation-1"), addAccountAddress: "/accounts/new" },
                protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
            },
        });
        await flushPromises();

        const region = pane.get('[aria-label="No accounts yet"]');
        expect(region.text()).toContain("Agents run on an account.");
        expect(region.text()).toContain("Add account");
        expect(region.find('a[href="/accounts/new"]').exists()).toBe(true);
        expect(pane.find('[aria-label="Composer"]').exists()).toBe(false);
    });

    it("shows the conversation and no such state once an account is signed in", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();

        expect(pane.find('[aria-label="No accounts yet"]').exists()).toBe(false);
        expect(pane.find('[aria-label="Composer"]').exists()).toBe(true);
    });

    it("keeps an ended chat's history and its composer, whose message asks the agent for a turn, and its agent menu", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const chat = chatWith("conversation-1");
        chat.selectedAgents[0] = { ...chat.selectedAgents[0], status: chatAgentStatus("stopped", "Stopped") };
        const pane = mount(ChatPane, {
            props: {
                chat,
                protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
            },
        });
        await flushPromises();

        expect(pane.find('[aria-label="Messages"]').exists()).toBe(true);
        expect(pane.find('[aria-label="Composer"]').exists()).toBe(true);
        expect(pane.find("[data-agent-row]").exists()).toBe(true);
    });

    it("places the agent's own menu above the composer, and no chat list there", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mountPane();
        await flushPromises();

        const row = pane.get("[data-agent-row]");
        expect(row.findComponent({ name: "AgentMenu" }).props("agent")).toMatchObject({
            id: pane.props("chat").selectedAgents[0].id,
        });
        expect(row.findComponent({ name: "ConversationMenu" }).exists()).toBe(false);
    });

    it("focuses the centred composer of a chat that opens with no message yet", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mount(ChatPane, {
            attachTo: document.body,
            props: {
                chat: chatWith("conversation-1", undefined, false),
                protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
            },
        });
        await flushPromises();

        expect(document.activeElement).toBe(pane.get('[aria-label="Composer"] textarea').element);
        pane.unmount();
    });

    it("focuses the composer of a chat with messages as it opens, and again when another chat is shown", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mount(ChatPane, {
            attachTo: document.body,
            props: {
                chat: chatWith("conversation-1"),
                protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
            },
        });
        await flushPromises();
        const opened = document.activeElement;
        (document.activeElement as HTMLElement | null)?.blur();

        await pane.setProps({ chat: chatWith("conversation-2") });
        await flushPromises();

        const composer = pane.get('[aria-label="Composer"] textarea').element;
        expect([opened, document.activeElement]).toEqual([composer, composer]);
        pane.unmount();
    });

    it("puts the focus in the composer when the user replies to a message", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const pane = mount(ChatPane, {
            attachTo: document.body,
            props: {
                chat: chatWith("conversation-1"),
                protectedProp: "window_chat_conversation", unreadProp: "unreadCount",
            },
        });
        await flushPromises();
        (document.activeElement as HTMLElement | null)?.blur();

        pane.findComponent({ name: "MessageList" }).vm.$emit("reply", { id: "m1", number: 1, body: "Build it" });
        await flushPromises();

        expect(document.activeElement).toBe(pane.get('[aria-label="Composer"] textarea').element);
        pane.unmount();
    });

    it("unfolds a new chat’s steps alone, with no composer, and shows and focuses the composer when ready", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const chat = chatWith("conversation-1", undefined, false);
        const paneProps = { chat, protectedProp: "window_chat_conversation", unreadProp: "unreadCount" };
        chat.selectedAgents[0] = { ...chat.selectedAgents[0], status: chatAgentStatus("starting", "Starting the session") };
        const pane = mount(ChatPane, {
            attachTo: document.body,
            props: paneProps,
        });
        await flushPromises();

        expect(pane.find('[aria-label="Composer"]').exists()).toBe(false);
        expect(pane.find("[data-agent-row]").exists()).toBe(false);
        const starting = pane.get("[data-chat-starting]");
        const steps = starting.findAll("ol > li > button");
        expect(steps.map((step) => step.text())).toEqual(["Preparing", "Starting the agent", "Ready"]);
        expect(steps[0].attributes("aria-current")).toBe("step");
        expect(steps[2].attributes("disabled")).toBeDefined();
        await steps[0].trigger("click");
        expect(starting.text()).toContain("Working on it");

        await pane.setProps({ chat: chatWith("conversation-1") });
        await flushPromises();
        expect(pane.find("[data-chat-starting]").exists()).toBe(false);
        expect(document.activeElement).toBe(pane.get('[aria-label="Composer"] textarea').element);
    });

    it("keeps the conversation and its composer once the owner wrote, while the agent starts after the message", async () => {
        revealedProps.value = new Set(["window_chat_conversation"]);
        const chat = chatWith("conversation-1");
        const paneProps = { chat, protectedProp: "window_chat_conversation", unreadProp: "unreadCount" };
        const written = chat.conversation!.entries[0];
        chat.conversation!.entries[0] = { ...written, author: "user:user-1", authorLabel: "Owner" };
        chat.selectedAgents[0] = { ...chat.selectedAgents[0], status: chatAgentStatus("starting", "Starting the session") };

        const pane = mount(ChatPane, {
            attachTo: document.body,
            props: paneProps,
        });
        await flushPromises();

        expect(pane.find("[data-chat-starting]").exists()).toBe(false);
        expect(pane.find('[aria-label="Composer"]').exists()).toBe(true);
    });
});
