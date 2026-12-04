// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ChatEntryData } from "@generated/types/chat";
import type { DockHeader, StateLabelNode } from "@shared/dockCards";
import type { ChatRun } from "../../../chatRuns";
import type { ConversationIntent } from "../../../composables/useConversationIntents";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { on: vi.fn(), post: vi.fn() },
    usePage: () => ({ props: { drivers: [] } }),
}));
vi.mock("@generated/routes/chat", () => ({
    react: () => ({ url: "/chat/react" }),
}));

const { default: MessageList } = await import("./MessageList.vue");

function intent(status: ConversationIntent["status"]): ConversationIntent {
    return {
        key: `key-${status}`,
        kind: "send",
        body: {},
        text: `Text while ${status}`,
        replyToId: null,
        status,
        refusal: null,
        isTransportOpen: status === "sending",
        confirmedGeneration: 0,
        checkedGeneration: 0,
    };
}

function message(
    number: number,
    author: string,
    authorLabel: string,
    options: {
        group?: number;
        body?: string;
        targetNumber?: number;
        delivery?: "sent" | "arrived" | "read" | "failed";
        deliveryFailure?: string;
        isReadByViewer?: boolean;
        bodyHtml?: string;
        driverKey?: string;
    } = {},
): ChatEntryData {
    const targetNumber = options.targetNumber ?? null;

    return {
        id: `m${number}`,
        type: "message",
        groupNumber: options.group ?? number,
        author,
        authorLabel,
        createdAt: `2026-11-22T13:0${number}:00Z`,
        message: {
            id: `m${number}`,
            number,
            body: options.body ?? `message ${number}`,
            bodyHtml: options.bodyHtml ?? `<p>${options.body ?? `message ${number}`}</p>`,
            targetMessageId: targetNumber === null ? null : `m${targetNumber}`,
            targetNumber,
            isReadByViewer: options.isReadByViewer ?? true,
            delivery: options.delivery ?? "sent",
            deliveryFailure: options.deliveryFailure ?? null,
            driverKey: options.driverKey ?? null,
            attachments: [],
        },
    } as ChatEntryData;
}

function listOf(
    props: {
        entries?: ChatEntryData[];
        pending?: ConversationIntent[];
        refused?: { entry: object; reason: string }[];
        viewer?: string;
        startWait?: string | null;
        runs?: ChatRun[];
        participants?: object[];
    } = {},
) {
    return mount(MessageList, {
        props: {
            entries: props.entries ?? [],
            hasOlder: false,
            pending: props.pending ?? [],
            refused: props.refused ?? [],
            viewer: props.viewer ?? "user:user-1",
            participants: props.participants ?? [],
            conversationProp: "page",
            inboxId: "inbox-chat",
            startWait: props.startWait ?? null,
            addresseeName: "Agent 3",
            runs: props.runs ?? [],
        } as never,
    });
}

/**
 * A chat mark entry whose card has this header.
 */
function markEntry(id: string, header: DockHeader): ChatEntryData {
    return {
        id,
        type: "event",
        groupNumber: 1,
        author: "agent:a1",
        authorLabel: "Builder",
        createdAt: "2026-11-22T13:04:00Z",
        event: {
            version: 1,
            placementId: `p-${id}`,
            source: { type: "chat.activity-mark", id },
            accessibleName: header.title,
            header,
            open: null,
            root: null,
        },
    } as ChatEntryData;
}

describe("MessageList", () => {
    it("shows a mark as what happened, then its value after a dot, and no time", () => {
        const header: DockHeader = {
            title: "Skill loaded",
            value: "journal-shell",
            icon: "skill",
            state: null,
            details: [],
            width: "fitted",
        };
        const list = listOf({ entries: [markEntry("e1", header)] });

        expect(list.get("[data-title-value]").text()).toBe("journal-shell");
        expect(list.text()).toContain("Skill loaded");
        expect(list.find("[data-event-time]").exists()).toBe(false);
    });

    it("turns a spinner while a mark's fact goes on and runs a compaction across the chat", () => {
        const busy: StateLabelNode = {
            type: "state-label",
            key: "state",
            text: "Stopping",
            tone: "note",
            mark: "busy",
        };
        const changing: DockHeader = {
            title: "Changed model",
            value: "sonnet",
            icon: "chip",
            state: busy,
            details: [],
            width: "fitted",
        };
        const compacting: DockHeader = {
            title: "Compacted",
            value: "",
            icon: "minimize",
            state: null,
            details: [],
            width: "full",
        };
        const changed = markEntry("e2", changing);
        const compacted = markEntry("e3", compacting);

        const list = listOf({ entries: [changed, compacted] });

        expect(list.findAll("[data-line-busy]")).toHaveLength(1);
        expect(list.findAll('[data-mark-width="full"]')).toHaveLength(1);
    });

    it("answers Reply from a message's context menu as the message's own Reply", () => {
        const list = listOf({ entries: [message(1, "agent:agent-3", "Agent 3")] });
        const id = list.get("article").attributes("id")!.replace("message-", "");
        const target = { target: { key: "chat.message", type: "message", id }, element: list.get("article").element };

        window.dispatchEvent(new CustomEvent("journal:context-dialog", { detail: { key: "chat.reply", target } }));

        expect(list.emitted("reply")).toHaveLength(1);
    });

    it("marks each reply with the driver it was written on, not the agent's driver now", () => {
        const list = listOf({
            entries: [
                message(1, "agent:agent-3", "Agent 3", { driverKey: "codex" }),
                message(2, "agent:agent-3", "Agent 3", { driverKey: "claude" }),
            ],
            participants: [{ actor: "agent:agent-3", driver: "claude" }],
        });

        expect(list.html()).toContain("Agent 3 · codex");
        expect(list.html()).toContain("Agent 3 · claude");
    });

    it("shows a send still settling as Sending with no reply or other action", () => {
        const list = listOf({ pending: [intent("sending")] });

        expect(list.text()).toContain("Text while sending");
        expect(list.text()).toContain("Sending…");
        expect(list.findAll("button")).toHaveLength(0);
    });

    it("offers Check again for an outcome no lookup could tell", async () => {
        const list = listOf({ pending: [intent("unknown")] });

        expect(list.text()).toContain("We couldn't confirm whether this was sent.");
        await list.get("button").trigger("click");
        expect(list.emitted("checkAgain")).toHaveLength(1);
    });

    it("shows a refused send with the server reason and its text, to restore or discard", async () => {
        const entry = { intentKey: "key-1", draftKey: "user-1/agent-1", text: "My reply", replyToId: null };
        const list = listOf({
            refused: [{ entry: { ...entry, generation: 1, keptAt: 0 }, reason: "The message changed." }],
        });

        expect(list.text()).toContain("My reply");
        expect(list.text()).toContain("The message changed.");
        const [restore, discard] = list.findAll("button");
        await restore.trigger("click");
        await discard.trigger("click");
        expect(list.emitted("restore")).toEqual([["key-1"]]);
        expect(list.emitted("discard")).toEqual([["key-1"]]);
    });

    it("puts who a reply answers and a line of the original above its text, as You for the viewer's own", () => {
        const entries = [
            message(1, "user:ada", "Ada", { body: "Agreed" }),
            message(2, "user:bea", "Bea", { body: "Thanks", targetNumber: 1 }),
        ];

        const asCy = listOf({ entries, viewer: "user:cy" });
        const reply = asCy.findAll("article")[1];
        expect(reply.text()).toContain("Ada");
        expect(reply.text().indexOf("Agreed")).toBeLessThan(reply.text().indexOf("Thanks"));
        expect(listOf({ entries, viewer: "user:ada" }).findAll("article")[1].text()).toContain("You");
    });

    it("names a reply to an original not loaded yet by its number", () => {
        const list = listOf({ entries: [message(5, "user:bea", "Bea", { targetNumber: 2 })], viewer: "user:cy" });

        expect(list.text()).toContain("Reply to message 2");
    });

    it("names an author once for a run of messages in one group and again for the next group", () => {
        const list = listOf({
            entries: [
                message(1, "agent:a1", "Builder", { group: 1 }),
                message(2, "agent:a1", "Builder", { group: 1 }),
                message(3, "agent:a1", "Builder", { group: 2 }),
            ],
            viewer: "user:ada",
        });

        const names = list.findAll("article").map((article) => article.text().includes("Builder"));
        expect(names).toEqual([true, false, true]);
    });

    it("shows a body as text, never as HTML", () => {
        const escaped = { body: "<b>bold</b>", bodyHtml: "<p>&lt;b&gt;bold&lt;/b&gt;</p>" };
        const list = listOf({ entries: [message(1, "user:ada", "Ada", escaped)], viewer: "user:cy" });

        expect(list.find("b").exists()).toBe(false);
        expect(list.text()).toContain("<b>bold</b>");
    });

    it("shows one tick and what a sent message waits for while the agent starts", () => {
        const list = listOf({
            entries: [message(1, "user:user-1", "You")],
            startWait: "Waiting for Agent 3 to start",
        });

        expect(list.get("[data-start-wait]").text()).toBe("Waiting for Agent 3 to start");
        expect(list.get("[data-ticks]").attributes("data-ticks")).toBe("sent");
        expect(list.get("[data-ticks]").attributes("aria-label")).toBe("Sent · not yet with Agent 3");
    });

    it("shows two ticks once the message arrived, and filled ticks once it was read", () => {
        const list = listOf({
            entries: [
                message(1, "user:user-1", "You", { delivery: "arrived" }),
                message(2, "user:user-1", "You", { delivery: "read" }),
            ],
            startWait: "Waiting for Agent 3 to start",
        });

        expect(list.findAll("[data-ticks]").map((ticks) => ticks.attributes("aria-label"))).toEqual([
            "Arrived at Agent 3",
            "Read by Agent 3",
        ]);
        expect(list.find("[data-start-wait]").exists()).toBe(false);
    });

    it("shows Not delivered with its reason and Retry, and puts no ticks under another's message", async () => {
        const list = listOf({
            entries: [
                message(1, "user:user-1", "You", { delivery: "failed", deliveryFailure: "The start was refused." }),
                message(2, "agent:a3", "Agent 3"),
            ],
        });

        expect(list.get('[data-delivery="failed"]').text()).toContain("Not delivered");
        expect(list.get('[data-delivery="failed"]').text()).toContain("The start was refused.");
        expect(list.findAll("[data-delivery]")).toHaveLength(1);
        await list.get("[data-retry-delivery]").trigger("click");
        expect(list.emitted("retryDelivery")).toEqual([["m1"]]);
    });

    it("shows no read state on an agent's message, read or not: only the viewer's own carry theirs", () => {
        const list = listOf({ entries: [message(1, "agent:a3", "Agent 3", { isReadByViewer: false })] });

        expect(list.text()).not.toContain("Unread");
        expect(list.findAll("[data-delivery]")).toHaveLength(0);
    });

    it("draws a turn's runs as one log after the owner's message, at the top of the agent's reply", () => {
        const run = (id: string, at: string, type: ChatRun["type"]): ChatRun => ({
            id,
            at,
            type,
            state: "done",
            label: "Opened a turn",
            lines: [],
        });
        const list = listOf({
            entries: [message(1, "user:user-1", "You"), message(3, "agent:agent-3", "Agent 3")],
            runs: [run("start", "2026-11-22T13:02:00Z", "start"), run("turn", "2026-11-22T13:02:30Z", "turn")],
        });

        const order = list.findAll("[data-debug-lines], [data-scroll-key], .contents").map((element) => element.text());
        const logs = list.findAll("[data-debug-lines]");

        expect(logs).toHaveLength(1);
        expect(logs[0].text()).toContain("Worked on your message · 0 steps");
        expect(order.findIndex((text) => text.includes("message 1"))).toBeLessThan(
            order.findIndex((text) => text.includes("Worked on your message")),
        );
    });

    it("shows session and stop marks after the last reply", () => {
        const stopped = {
            id: "stop",
            at: "2026-11-22T13:04:00Z",
            type: "interrupt",
            state: "done",
            label: "Stopped the turn",
            lines: [],
        } satisfies ChatRun;
        const ended = {
            id: "end",
            at: "2026-11-22T13:05:00Z",
            type: "end",
            state: "done",
            label: "Ended the session",
            lines: [],
        } satisfies ChatRun;
        const list = listOf({
            entries: [message(3, "agent:agent-3", "Agent 3")],
            runs: [stopped, ended],
        });

        expect(list.findAll("[data-debug-lines]").map((log) => log.text())).toEqual([stopped.label, ended.label]);
        expect(list.get("[data-debug-lines]").element.previousElementSibling?.hasAttribute("data-turn")).toBe(true);
    });
    it("draws an agent's Markdown and keeps your own text as typed", () => {
        const reply = message(1, "agent:a3", "Agent 3", {
            body: "Run `ls`",
            bodyHtml: "<p>Run <code>ls</code></p>",
        });
        const mine = message(2, "user:user-1", "You", { body: "Use `ls`" });
        const articles = listOf({ entries: [reply, mine] }).findAll("article");

        expect(articles[0]?.get("code").text()).toBe("ls");
        expect(articles[1]?.text()).toContain("Use `ls`");
    });
});
