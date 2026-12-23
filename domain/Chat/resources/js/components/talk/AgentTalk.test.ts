// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ChatEntryData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/chats/1" }),
    router: { on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: AgentTalk } = await import("./AgentTalk.vue");

function message(id: string, name: string, more: Partial<ChatEntryData> = {}): ChatEntryData {
    return {
        id,
        actorId: name,
        type: "message",
        author: { name, initials: name[0], mark: null },
        text: `Words of ${id}`,
        html: `<p>Words of ${id}</p>`,
        textBlocks: [],
        attachments: [],
        at: "2026-12-23T20:39:00Z",
        ...more,
    } as unknown as ChatEntryData;
}

it("puts the agent of the chat on one side and the other on the other, with one name above messages in a row", () => {
    const entries = [message("m1", "Bolt"), message("m2", "Wren"), message("m3", "Wren"), message("m4", "Bolt")];
    const talk = mount(AgentTalk, { props: { entries, ownActorIds: ["Wren"], litId: "m3" } });
    const runs = talk.findAll("[data-side]");

    expect(runs.map((run) => run.attributes("data-side"))).toEqual(["other", "own", "other"]);
    expect(runs[1].findAll("[data-agent-talk-bubble]")).toHaveLength(2);
    expect(runs[1].findAll("header")).toHaveLength(1);
    expect(runs[1].get("header").text()).toContain("Wren");
    expect(talk.findAll(".agent-talk-lit").map((bubble) => bubble.attributes("data-message-id"))).toEqual(["m3"]);
});

it("puts a subagent on the other side, with what it changed and whether it waits for an answer", () => {
    const written = (isBySubagent: boolean, changes: string | null) =>
        ({ isBySubagent, changes, type: "message" }) as unknown as ChatEntryData["subagentMessage"];
    const entries = [
        message("m1", "Wren", { subagentMessage: written(false, null) }),
        message("m2", "Mei", { subagentMessage: written(true, "3 files"), requestsAnswer: true }),
    ];
    const talk = mount(AgentTalk, { props: { entries, litId: null } });
    const runs = talk.findAll("[data-side]");

    expect(runs.map((run) => run.attributes("data-side"))).toEqual(["own", "other"]);
    expect(runs[1].text()).toContain("3 files");
    expect(runs[1].find("[data-answer-requested]").exists()).toBe(true);
});
