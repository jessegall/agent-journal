// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";
import Runs from "./Runs.vue";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, visit: () => undefined, on: () => () => undefined },
}));
vi.mock("./SequenceEditor.vue", () => ({
    default: { props: ["name"], template: "<div data-editor>{{ name }}</div>" },
}));

const release = { id: "s1", name: "Release", summary: "", stepCount: 1 };
const base = { sequences: [release], chosen: null, editor: null, sequenceId: null, canDraft: false, canReadRuns: true };

describe("the Sequences page", () => {
    it("lists the sequences with their step count and offers the runs view", () => {
        const view = mount(Index, { props: base });

        expect(view.get("[data-sequences]").text()).toContain("1 step");
        expect(view.get("[data-page-views]").text()).toContain("Runs");
    });

    it("reads the chosen sequence with its steps and Edit steps", () => {
        const chosen = {
            id: "s1",
            name: "Release",
            summary: "",
            steps: [{ id: "b", title: "Build", runsWhen: "held", doneWhen: "green" }],
        };
        const view = mount(Index, { props: { ...base, chosen, sequenceId: "s1" } });

        expect(view.get("[data-sequence-steps]").text()).toContain("done when green");
        expect(view.text()).toContain("Edit steps");
    });

    it("shows the editor in place of the reader while steps are written", () => {
        const editor = {
            name: "Draft",
            steps: [],
            saveAddress: "/sequences/create",
            method: "POST",
            cancelAddress: "/sequences",
        };
        const view = mount(Index, { props: { ...base, editor } });

        expect(view.get("[data-editor]").text()).toBe("Draft");
    });
});

describe("the Runs page", () => {
    it("marks the step a running run is on", () => {
        const run = {
            id: "r1",
            number: 3,
            name: "Release",
            status: "running" as const,
            currentStep: 2,
            steps: ["Build", "Ship"],
        };
        const list = { followers: [], follower: "user:1", runs: [run], total: 1, page: 1, lastPage: 1 };
        const view = mount(Runs, { props: { list, run } });

        expect(view.get("[data-runs]").text()).toContain("step 2 of 2 · Ship");
        expect(view.get("[aria-current='step']").text()).toContain("Current");
    });
});
