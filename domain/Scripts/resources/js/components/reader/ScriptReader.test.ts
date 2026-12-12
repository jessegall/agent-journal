// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { EditorView } from "@codemirror/view";
import type { ScriptTestPanelData } from "@generated/types/scripts";

const posts: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (url: string) => posts.push(url), get: () => undefined, reload: () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ScriptReader } = await import("./ScriptReader.vue");

const source = 'ON PromptSubmitted\n  YIELD "Read the diff."\nEND';
const flow = {
    trigger: "PromptSubmitted",
    line: 1,
    endLine: 3,
    steps: [{ keyword: "YIELD", text: '"Read the diff."', line: 2, yes: [], no: [] }],
};

const panels = [
    {
        key: "check",
        label: "Check",
        href: "/scripts/s1",
    },
    {
        key: "test",
        label: "Test",
        href: "/scripts/s1/test",
    },
];

type Opened = { openKey?: string; test?: ScriptTestPanelData | null };

async function editor(problems: { line: number; message: string }[] = [], opened: Opened = {}) {
    const view = mount(ScriptReader, {
        attachTo: document.body,
        attrs: { test: opened.test ?? null },
        props: {
            reader: { title: "Review", fields: [], sections: [], primaryActions: [], secondaryActions: [], forms: [] },
            vocabulary: { keywords: ["ON", "YIELD", "END"], hooks: ["PromptSubmitted"] },
            script: { id: "s1", actorId: "a1", name: "Review", source, workingCopy: null },
            compilation: { problems, flows: problems.length === 0 ? [flow] : [] },
            revisionNumber: 4,
            panels: {
                openKey: opened.openKey ?? "check",
                component: {
                    owner: "Scripts",
                    path: `components/reader/${opened.openKey === "test" ? "ScriptTestPanel" : "ScriptCompilationPanel"}`,
                },
                panels,
            },
        },
    });
    await vi.dynamicImportSettled();
    await flushPromises();

    return view;
}

afterEach(() => {
    posts.length = 0;
    document.body.innerHTML = "";
});

it("edits the working copy, shows the check and its flow, and saves the next revision", async () => {
    const view = await editor();

    expect(view.get("[data-script-editor] .cm-content").text()).toContain("PromptSubmitted");
    expect(view.get("[data-script-status]").text()).toContain("Revision 4 saved");
    expect(view.find("[data-script-no-problems]").exists()).toBe(true);
    expect(view.find('[data-script-flow-step="2"]').exists()).toBe(true);

    await view.get("[data-script-save]").trigger("click");

    expect(posts.at(-1)).toContain("/scripts/s1/revisions");
    view.unmount();
});

it("lists the check's problems and keeps the next revision from being saved", async () => {
    const view = await editor([{ line: 1, message: "Unknown trigger Nowhere." }]);

    expect(view.get("[data-script-problems]").text()).toContain("Line 1: Unknown trigger Nowhere.");
    expect(view.get("[data-script-problem-count]").text()).toBe("1 problem");

    await view.get("[data-script-save]").trigger("click");

    expect(posts).toEqual([]);
    view.unmount();
});

it("shows a run's cases in the Test tab, goes to a line and runs it again", async () => {
    const view = await editor([], {
        openKey: "test",
        test: {
            runId: "r3",
            title: "Test run 3",
            line: "Run by Ada on the working copy as it is now",
            passedLabel: "1 passed",
            failedLabel: "1 failed",
            runs: [{ value: "r3", label: "Run 3" }],
            items: [
                {
                    trigger: "PromptSubmitted",
                    situation: "a question",
                    hasPassed: true,
                    resultLabel: "Passed",
                    given: '"Read the diff."',
                    expected: "a line for the agent or a command",
                    commands: "CreateTaskCommand",
                    lines: [2],
                },
                {
                    trigger: "StopRequested",
                    situation: "open tasks",
                    hasPassed: false,
                    resultLabel: "Failed",
                    given: "nothing",
                    expected: "a refusal",
                    commands: "",
                    lines: [],
                },
            ],
            repeatHref: "/scripts/s1/test-runs?testRun=r3",
            repeatLabel: "Run again",
            note: "Nothing was carried out.",
        },
    });

    expect(view.get("[data-script-test-failed]").text()).toBe("1 failed");
    expect(view.get('[data-script-test-case="passed"]').text()).toContain("CreateTaskCommand");
    expect(view.get('[data-script-test-case="failed"]').find("button").exists()).toBe(false);

    await view.get("[data-script-test-repeat]").trigger("click");

    expect(posts.at(-1)).toContain("/scripts/s1/test-runs");
    view.unmount();
});

it("says how to get a run while the script has none", async () => {
    const view = await editor([], { openKey: "test" });

    expect(view.find("[data-script-test-empty]").exists()).toBe(true);
    view.unmount();
});

it("offers each panel at its own address", async () => {
    const view = await editor();

    expect(view.findAll('[role="tab"]').map((tab) => tab.attributes("href"))).toEqual([
        "/scripts/s1",
        "/scripts/s1/test",
    ]);
    view.unmount();
});

it("takes over what an agent changed, and offers it when something was typed since", async () => {
    const view = await editor();
    const script = { id: "s1", actorId: "a1", name: "Review", source, workingCopy: "ON StopRequested\nEND" };
    const content = () => view.get("[data-script-editor] .cm-content").text();

    await view.setProps({ script });
    expect(content()).toContain("StopRequested");
    expect(view.find("[data-script-offered]").exists()).toBe(false);

    const typed = EditorView.findFromDOM(view.get(".cm-editor").element as HTMLElement);
    typed?.dispatch({ changes: { from: 0, insert: "ON " } });
    await view.setProps({ script: { ...script, workingCopy: "ON SessionStarted\nEND" } });
    expect(content()).not.toContain("SessionStarted");

    await view.get("[data-script-take-over]").trigger("click");
    expect(content()).toContain("SessionStarted");
    view.unmount();
});
