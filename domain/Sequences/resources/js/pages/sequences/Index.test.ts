// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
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

const release = { key: "s1", label: "Release", line: "1 step", href: "/sequences/s1", icon: null, mark: null, markLabel: null };
const views = [
    { label: "Sequences", href: "/sequences", isCurrent: true },
    { label: "Runs", href: "/sequences/runs", isCurrent: false },
];
const base = { layout: listPageLayout({ items: [release], views }), chosen: undefined, editor: undefined };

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
            steps: [{ id: "b", title: "Build", runsWhen: "held", doneWhen: "green", conditionScript: null, actionScript: null }],
        };
        const view = mount(Index, { props: { ...base, chosen } });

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
        const row = { key: "r1", label: "Run 3", line: "Release · step 2 of 2 · Ship", href: "/sequences/runs/3", icon: null, mark: null, markLabel: null };
        const view = mount(Runs, { props: { layout: listPageLayout({ items: [row], selectedKey: "r1" }), run } });

        expect(view.get("[data-runs]").text()).toContain("step 2 of 2 · Ship");
        expect(view.get("[aria-current='step']").text()).toContain("Current");
    });
});
