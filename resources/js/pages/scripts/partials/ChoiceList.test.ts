// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
}));

const { default: ChoiceList } = await import("./ChoiceList.vue");

const sections = [
    {
        label: "Saved",
        options: [
            { value: "deploy", label: "Deploy check", detail: "Runs the deploy steps" },
            { value: "review", label: "Review", detail: "Asks for a review" },
        ],
    },
    { label: "Built in", options: [{ value: "tests", label: "Run tests", detail: "Runs the suite" }] },
];

function choiceList(props: Record<string, unknown> = {}) {
    return mount(ChoiceList<string>, {
        attachTo: document.body,
        props: { label: "Templates", sections, emptyText: "No templates", modelValue: null, ...props },
    });
}

function shownLabels(view: ReturnType<typeof choiceList>): string[] {
    return view.findAll('[role="option"]').map((option) => option.text());
}

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = "";
});

describe("ChoiceList", () => {
    it("lists every section under its heading, each option with its detail, and chooses one on click", async () => {
        const view = choiceList();

        expect(view.text()).toContain("Saved");
        expect(view.text()).toContain("Built in");
        expect(shownLabels(view)).toEqual([
            "Deploy checkRuns the deploy steps",
            "ReviewAsks for a review",
            "Run testsRuns the suite",
        ]);

        await view.findAll('[role="option"]')[2].trigger("click");

        expect(view.emitted("update:modelValue")?.[0]).toEqual(["tests"]);
    });

    it("ends every option in a switch, on only for the chosen one", () => {
        const view = choiceList({ modelValue: "review" });
        const switches = view.findAll('[role="option"]').map((option) => option.find("[data-switch-mark]"));

        expect(switches.every((mark) => mark.exists())).toBe(true);
        expect(switches.map((mark) => mark.classes().includes("bg-brand"))).toEqual([false, true, false]);
    });

    it("narrows the list to the options whose label or detail holds the words, and says when none does", async () => {
        const view = choiceList({ searchLabel: "Search templates" });
        const search = view.get('[role="combobox"]');

        await search.setValue("review");

        expect(shownLabels(view)).toEqual(["ReviewAsks for a review"]);
        expect(view.text()).not.toContain("Built in");

        await search.setValue("nothing like this");

        expect(view.find("[data-choice-list-empty]").text()).toBe("No templates");
    });

    it("chooses the active option with Enter from the search field", async () => {
        const view = choiceList({ searchLabel: "Search templates" });
        const search = view.get('[role="combobox"]');

        await search.setValue("suite");
        await flushPromises();
        await search.trigger("keydown", { key: "Enter" });

        expect(view.emitted("update:modelValue")?.[0]).toEqual(["tests"]);
    });

    it("sends the words to its page after a pause when the page searches, and leaves the list as given", async () => {
        vi.useFakeTimers();
        const view = choiceList({ searchLabel: "Search templates", searchesItself: false });

        await view.get('[role="combobox"]').setValue("deploy");

        expect(view.emitted("search")).toBeUndefined();
        expect(shownLabels(view)).toHaveLength(3);

        vi.advanceTimersByTime(300);

        expect(view.emitted("search")?.[0]).toEqual(["deploy"]);
    });
});
