// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";
import { declaredLooks } from "@library/testing/driverLooks";
import { chatAgent } from "../../../testing/chatAgent";

const visited: string[] = [];

// The page every chat is drawn on carries the drivers' looks, which each row's mark reads.
vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ url: "/", props: { drivers: declaredLooks, viewer: { id: "user-1" } } }),
    // Choosing a chat visits its page; the agent is the last part of the address.
    router: { on: () => () => undefined, visit: (to: { url: string }) => visited.push(to.url.split("/").pop() ?? "") },
}));

// Each page the list asks its loader for after the first, and the agents the loader answers with.
const pageReads: unknown[] = [];
const laterAgents: AgentOptionData[] = [];

vi.mock("@library/loaders", () => ({
    chatAgentPage: { key: "agent-page" },
    LoaderCancelled: class extends Error {},
    load: (_loader: unknown, cursor: unknown) => {
        pageReads.push(cursor);

        return Promise.resolve({ status: "ok", value: { agents: laterAgents, next: null } });
    },
}));

const { default: ConversationMenu } = await import("./ConversationMenu.vue");
const { HANDED_RECORD_TYPE, useHandOver } = await import("../../../composables/useHandOver");

const agents = [
    chatAgent("main", "Main agent", { isMain: true, lastActiveAt: "2026-11-28T09:00:00Z" }),
    chatAgent("reviewer", "Reviewer", {
        lastActiveAt: "2026-11-28T10:00:00Z",
        waitsOnYou: true,
        unreadCount: 3,
    }),
    chatAgent("writer", "Writer", { lastActiveAt: "2026-11-28T08:00:00Z" }),
    chatAgent("old", "Old writer", { isRetired: true }),
];

async function openList(shown: AgentOptionData[] = agents) {
    const list = mount(ConversationMenu, {
        props: {
            agents: shown,
            selectedAgentId: "main",
            openAgentIds: ["main"],
        },
    });
    await list.get("[data-chat-list-trigger]").trigger("click");
    await flushPromises();

    return list;
}

function rowIds(list: Awaited<ReturnType<typeof openList>>): string[] {
    return list.findAll("[data-conversation]").map((row) => row.attributes("data-conversation") ?? "");
}

describe("ConversationMenu", () => {
    it("reads the next page of chats from its cursor and lists it after the first, each agent once", async () => {
        laterAgents.splice(0, laterAgents.length, chatAgent("writer", "Writer"), chatAgent("planner", "Planner"));
        const cursor = { afterAgentId: "writer", afterActiveAt: "2026-11-28 08:00:00" };
        const list = mount(ConversationMenu, {
            props: { agents, nextAgents: cursor, selectedAgentId: "main", openAgentIds: ["main"] },
        });
        await list.get("[data-chat-list-trigger]").trigger("click");
        await flushPromises();

        await list.get("[data-more-chats]").trigger("click");
        await flushPromises();

        expect(pageReads).toEqual([cursor]);
        expect(rowIds(list)).toEqual(["main", "reviewer", "writer", "planner"]);
        expect(list.find("[data-more-chats]").exists()).toBe(false);
    });

    it("lists the chats On Home first, then the Recent ones most recently active first, retired agents hidden", async () => {
        const list = await openList();

        expect(list.findAll("[data-group]").map((group) => group.attributes("data-group"))).toEqual([
            "On Home",
            "Recent",
        ]);
        expect(rowIds(list)).toEqual(["main", "reviewer", "writer"]);
        expect(list.get('[data-conversation="main"]').text()).toContain("main");
        expect(list.get('[data-conversation="main"]').attributes("aria-current")).toBe("true");
    });

    it("shows a row's unread count and a chip when its question waits on the viewer", async () => {
        const row = (await openList()).get('[data-conversation="reviewer"]');

        expect(row.find('[aria-label="3 unread"]').exists()).toBe(true);
        expect(row.find("[data-waits-on-you]").exists()).toBe(true);
    });

    it("shows each row's state on its avatar's mark, with no spinner", async () => {
        const list = await openList();
        const stateOf = (id: string) =>
            list.get(`[data-conversation="${id}"] [data-agent-state]`).attributes("data-agent-state");

        expect(stateOf("main")).toBe("idle");
        expect(stateOf("reviewer")).toBe("waiting");
        expect(list.find('[data-conversation="reviewer"] [data-mark-badge="waiting"]').exists()).toBe(true);
        expect(list.find(".spinner").exists()).toBe(false);
    });

    it("searches the names and underlines the match", async () => {
        const list = await openList();

        await list.get('input[role="combobox"]').setValue("writ");

        expect(rowIds(list)).toEqual(["writer"]);
        expect(list.get('[data-conversation="writer"] u').text()).toBe("Writ");
    });

    it("says when nothing matches, and offers New chat and the retired agents that match", async () => {
        const list = await openList();

        await list.get('input[role="combobox"]').setValue("old");

        expect(list.get("[data-no-match]").text()).toContain("No chat matches “old”");
        expect(list.get("[data-no-match]").text()).toContain("Show retired agents");
        await list.findAll("[data-no-match] button").at(-1)?.trigger("click");
        expect(list.emitted("newChat")).toHaveLength(1);
    });

    it("filters to the main agents, the helpers, or the chats that wait on the viewer with their count", async () => {
        const list = await openList();

        await list.get('[data-filter="main"]').trigger("click");
        expect(rowIds(list)).toEqual(["main"]);

        await list.get('[data-filter="helper"]').trigger("click");
        expect(rowIds(list)).toEqual(["reviewer", "writer"]);

        expect(list.get('[data-filter="waiting"]').text()).toContain("1");
        await list.get('[data-filter="waiting"]').trigger("click");
        expect(rowIds(list)).toEqual(["reviewer"]);
    });

    it("shows the retired agents behind a toggle", async () => {
        const list = await openList();

        expect(list.get("[data-retired-toggle]").text()).toBe("Show 1 retired agents");
        await list.get("[data-retired-toggle]").trigger("click");

        expect(rowIds(list)).toContain("old");
        expect(list.get("[data-retired-toggle]").text()).toBe("Hide retired agents");
    });

    it("caps the list at 336 px and scrolls it, with its bottom row outside it", async () => {
        const list = await openList();
        const rows = list.get("[data-chat-list]");

        expect(rows.classes()).toContain("max-h-[336px]");
        expect(rows.classes()).toContain("overflow-y-auto");
        expect(rows.find("[data-new-chat]").exists()).toBe(false);
        expect(list.find("[data-new-chat]").exists()).toBe(true);
    });

    it("lists no group chat and offers no New group chat or Add someone", async () => {
        const list = await openList();

        expect(list.text()).not.toContain("Group");
        expect(list.find("[data-new-group]").exists()).toBe(false);
        expect(list.find("[data-add-someone]").exists()).toBe(false);
    });

    it("opens from Find, named for what it finds with its shortcut", async () => {
        const list = await openList();
        const find = list.get("[data-chat-list-trigger]");

        expect(find.attributes("aria-label")).toBe("Find a chat or an agent · ⌥F");
        expect(find.attributes("aria-expanded")).toBe("true");
        expect(list.find("[data-popover-above]").exists()).toBe(false);
    });

    it("opens a chat with Enter", async () => {
        visited.length = 0;
        const list = await openList();
        await list.get('input[role="combobox"]').trigger("keydown", { key: "Enter" });

        expect(visited).toEqual(["main"]);
    });

    it("holds New chat at its bottom and no agent's actions", async () => {
        const list = await openList([
            chatAgent("main", "Main agent", {
                sessionId: "session-1",
                hasTerminal: true,
                status: { ...agents[0].status, actions: [{ type: "stop", label: "End session" }] },
            }),
        ]);
        await list.get("[data-new-chat]").trigger("click");

        expect(list.emitted("newChat")).toHaveLength(1);
        for (const action of ["end-session", "switch-driver", "technical-details", "stop-turn", "open-terminal"]) {
            expect(list.find(`[data-${action}]`).exists()).toBe(false);
        }
        expect(list.find("[data-agent-run-settings]").exists()).toBe(false);
    });

    it("hands a record let go on a chat to that agent, whose chat opens", async () => {
        visited.length = 0;
        const record = { title: "Doc 101", reference: "/documents/101" };
        const dataTransfer = {
            types: [HANDED_RECORD_TYPE],
            getData: () => JSON.stringify(record),
        };

        await (await openList()).get('[data-conversation="reviewer"]').trigger("drop", { dataTransfer });

        expect(visited).toEqual(["reviewer"]);
        expect(useHandOver().takeFor("reviewer")).toEqual({
            agentId: "reviewer",
            text: "Read this, please: Doc 101 (/documents/101)",
        });
    });
});
