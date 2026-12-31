// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { TalkMessageData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/chats/1" }),
    router: { on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: AgentTalk } = await import("./AgentTalk.vue");

function message(id: string, name: string, more: Partial<TalkMessageData> = {}): TalkMessageData {
    return {
        id,
        actorId: name,
        author: { name, initials: name[0], mark: null, isPerson: false, journalName: null },
        isByAssignee: false,
        isOwn: false,
        text: `Words of ${id}`,
        html: `<p>Words of ${id}</p>`,
        textBlocks: [],
        attachments: [],
        changes: null,
        requestsAnswer: false,
        isNarration: false,
        at: "2026-12-23T20:39:00Z",
        ...more,
    };
}

it("puts the agent of the chat on one side and the other on the other, with one name above messages in a row", () => {
    const messages = [
        message("m1", "Bolt"),
        message("m2", "Wren", { isOwn: true }),
        message("m3", "Wren", { isOwn: true }),
        message("m4", "Bolt"),
    ];
    const talk = mount(AgentTalk, { props: { messages, litId: "m3" } });
    const runs = talk.findAll("[data-side]");

    expect(runs.map((run) => run.attributes("data-side"))).toEqual(["other", "own", "other"]);
    expect(runs[1].findAll("[data-agent-talk-bubble]")).toHaveLength(2);
    expect(runs[1].findAll("header")).toHaveLength(1);
    expect(runs[1].get("header").text()).toContain("Wren");
    expect(talk.findAll(".agent-talk-lit").map((bubble) => bubble.attributes("data-message-id"))).toEqual(["m3"]);
});

it("puts a child on the other side, with what it changed and whether it waits for an answer", () => {
    const messages = [
        message("m1", "Wren", { isOwn: true }),
        message("m2", "Mei", { isByAssignee: true, changes: "3 files", requestsAnswer: true }),
    ];
    const talk = mount(AgentTalk, { props: { messages, litId: null } });
    const runs = talk.findAll("[data-side]");

    expect(runs.map((run) => run.attributes("data-side"))).toEqual(["own", "other"]);
    expect(runs[1].text()).toContain("3 files");
    expect(runs[1].find("[data-answer-requested]").exists()).toBe(true);
});
