// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ChatSubagentData } from "@generated/types/chat";
import SubagentReader from "./SubagentReader.vue";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {}, url: "/chats/1/subagents/2" }),
    router: { on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const SUBAGENT: ChatSubagentData = {
    reader: {
        title: "Count the routes",
        facts: [],
        badge: null,
        contextMenu: null,
        menu: null,
        fields: [],
        settings: [],
        hasFoldedBody: false,
        textBlocks: [],
        sections: [],
        factSections: [],
        notices: [],
    },
    work: "Count the routes of every domain.",
    files: [{ path: "domain/Chat/x.vue", added: 3, removed: 1 }],
    activity: [],
    agentHref: "/agents/2",
};

const LABELS = { inputLabel: "Input", outputLabel: "Output", noOutputText: "No output" };

function draw(subagent: ChatSubagentData) {
    return mount(SubagentReader, { props: { subagent, labels: LABELS } });
}

it("shows the task, each changed file with its lines and the way to the agent", () => {
    const view = draw(SUBAGENT);
    const files = view.get("[data-subagent-files]");

    expect(view.text()).toContain("Count the routes of every domain.");
    expect(files.text()).toContain("x.vue");
    expect(files.text()).toContain("+3");
    expect(files.text()).toContain("−1");
    expect(view.text()).toContain("No tools used.");
    expect(view.get("[data-open-agent]").attributes("href")).toBe("/agents/2");
});

it("leaves out the task of a subagent that was given none, and says that no files changed", () => {
    const view = draw({ ...SUBAGENT, work: null, files: [] });

    expect(view.find("[data-folded-text]").exists()).toBe(false);
    expect(view.text()).toContain("No files changed.");
});
