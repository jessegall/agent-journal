// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { draftFor, keepDraft } from "../../scriptDrafts";
import { EditorView } from "@codemirror/view";
import type { ScriptTestPanelData } from "@generated/types/scripts";

const posts: string[] = [];
const sent: unknown[] = [];
const pending: { onSuccess?: (page: unknown) => void; onError?: () => void; onFinish?: () => void }[] = [];
let holdUpdates = false;
let checkedFlows: unknown[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell, viewer: { id: "ann", type: "user" } } }),
    useForm: (data: unknown) => ({
        post: (
            url: string,
            options?: { onSuccess?: (page: unknown) => void; onError?: () => void; onFinish?: () => void },
        ) => {
            posts.push(url);
            sent.push(data);

            if (holdUpdates && url === "/scripts/s1") {
                pending.push(options ?? {});

                return;
            }

            if (url.endsWith("/scripts/compile")) {
                options?.onSuccess?.({ flash: { scriptCompilation: { problems: [], flows: checkedFlows } } });
            }
        },
    }),
    router: {
        get: () => undefined,
        reload: () => undefined,
        on: () => () => undefined,
    },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { menuHosted } = await import("@shared/testing/pageActionHost");

const { default: ScriptReader } = await import("./ScriptReader.vue");

const source = 'ON PromptSubmitted AS hook\n  SEND "Read the diff."\nEND';
const flow = {
    trigger: "PromptSubmitted",
    line: 1,
    endLine: 3,
    steps: [{ keyword: "SEND", text: '"Read the diff."', line: 2, yes: [], no: [] }],
};

const panels = [
    {
        key: "check",
        label: "Check",
        icon: "todos" as const,
        href: "/scripts/s1",
    },
    {
        key: "flow",
        label: "Flow",
        icon: "sequence" as const,
        href: "/scripts/s1/flow",
    },
    {
        key: "test",
        label: "Test",
        icon: "activity" as const,
        href: "/scripts/s1/test",
    },
];

const panelFiles: Record<string, string> = {
    check: "ScriptCompilationPanel",
    flow: "ScriptFlowPanel",
    test: "ScriptTestPanel",
};

type Opened = { openKey?: string; test?: ScriptTestPanelData | null };

async function editor(problems: { line: number; message: string }[] = [], opened: Opened = {}) {
    const view = mount(menuHosted(ScriptReader), {
        attachTo: document.body,
        attrs: { test: opened.test ?? null },
        props: {
            reader: {
                title: "Review",
                facts: [],
                fields: [],
                textBlocks: [],
                sections: [],
                settings: [],
                pills: [],
                factSections: [],
                notices: [],
                contextMenu: null,
                menu: null,
            },
            vocabulary: {
                keywords: [
                    { words: "ON", help: "Starts a handler." },
                    { words: "SEND", help: "Sends a line." },
                    { words: "END", help: "Ends a handler." },
                ],
                comparisons: [],
                grammarWords: [],
                triggers: [{ name: "PromptSubmitted", key: "PromptSubmitted", valuesName: "hook", values: [] }],
                commands: [],
                scopes: [],
                pages: [],
                enums: [],
            },
            script: { id: "s1", actorId: "a1", name: "Review", source },
            compilation: { problems, flows: problems.length === 0 ? [flow] : [] },
            panel: {
                key: "script",
                label: "Beside the script",
                closeLabel: "Close",
                widthLabel: "Resize",
                menu: null,
                openKey: opened.openKey ?? "check",
                component: {
                    owner: "Scripts",
                    path: `components/reader/${panelFiles[opened.openKey ?? "check"]}`,
                },
                tabs: panels,
            },
        },
    });
    await vi.dynamicImportSettled();
    await flushPromises();

    return view;
}

afterEach(() => {
    vi.useRealTimers();
    checkedFlows = [];
    holdUpdates = false;
    pending.length = 0;
    posts.length = 0;
    sent.length = 0;
    document.body.innerHTML = "";
    localStorage.clear();
});

it("edits the script, shows the check, and saves the text that is seen", async () => {
    const view = await editor();

    expect(view.get("[data-script-editor] .cm-content").text()).toContain("PromptSubmitted");
    expect(view.get("[data-script-status]").text()).toBe("Saved");
    expect(view.find("[data-script-no-problems]").exists()).toBe(true);

    const typed = EditorView.findFromDOM(view.get(".cm-editor").element as HTMLElement);
    typed?.dispatch({ changes: { from: source.length, insert: "\n" } });
    await flushPromises();

    expect(view.get("[data-script-status]").text()).toBe("Not saved yet");
    await view.get("[data-script-save]").trigger("click");

    expect(posts.at(-1)).toBe("/scripts/s1");
    expect(sent.at(-1)).toEqual({ source: `${source}\n`, baseSource: source });
    view.unmount();
});

it("lists the check's problems and keeps the script from being saved", async () => {
    const view = await editor([{ line: 1, message: "Unknown trigger Nowhere." }]);

    expect(view.get("[data-script-problems]").text()).toContain("Unknown trigger Nowhere.");
    expect(view.get("[data-script-status]").text()).toBe("1 problem");
    expect(view.get("[data-script-save]").text()).toBe("Save");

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
            line: "Run by Ada on the script as it is now",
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
        "/scripts/s1/flow",
        "/scripts/s1/test",
    ]);
    view.unmount();
});

it("takes over what an agent changed, and offers it when something was typed since", async () => {
    const view = await editor();
    const script = { id: "s1", actorId: "a1", name: "Review", source: "ON StopRequested AS hook\nEND" };
    const content = () => view.get("[data-script-editor] .cm-content").text();

    await view.setProps({ script });
    expect(content()).toContain("StopRequested");
    expect(view.find("[data-script-offered]").exists()).toBe(false);

    const typed = EditorView.findFromDOM(view.get(".cm-editor").element as HTMLElement);
    typed?.dispatch({ changes: { from: 0, insert: "ON " } });
    await view.setProps({ script: { ...script, source: "ON SessionStarted AS hook\nEND" } });
    expect(content()).not.toContain("SessionStarted");

    await view.get("[data-script-take-over]").trigger("click");
    expect(content()).toContain("SessionStarted");
    view.unmount();
});

it("takes over what someone else wrote, says which line changed, and puts the old text back", async () => {
    const view = await editor();
    const written = source.replace("Read the diff.", "Read every line.");
    await view.setProps({ script: { id: "s1", actorId: "a1", name: "Review", source: written } });

    expect(view.get("[data-script-editor] .cm-content").text()).toContain("Read every line.");
    expect(view.get("[data-script-taken]").text()).toContain("Line 2");
    await view.get("[data-script-undo]").trigger("click");
    expect(view.get("[data-script-editor] .cm-content").text()).toContain("Read the diff.");
    expect(view.find("[data-script-taken]").exists()).toBe(false);
    expect(view.get("[data-script-status]").text()).toBe("Not saved yet");
    view.unmount();
});

it("shows the flow large in the editor's place, and goes back to the editor for a line", async () => {
    const view = await editor([], { openKey: "flow" });
    const page = () => view.get("[data-script-editor]").element.firstElementChild;

    await view.get("[data-script-flow-large]").trigger("click");
    expect(page()?.classList.contains("hidden")).toBe(true);
    expect(localStorage.getItem("script-flow-position")).toBe("large");

    await view.get('[data-script-flow-step="2"]').trigger("click");
    await flushPromises();
    expect(page()?.classList.contains("hidden")).toBe(false);
    expect(view.get("[data-script-cursor]").text()).toContain("Ln 2");
    view.unmount();
});

it("draws the flow of the typed script, also before it is saved", async () => {
    vi.useFakeTimers();
    const view = await editor([], { openKey: "flow" });
    await view.setProps({ compilation: { problems: [], flows: [] } });

    expect(view.find('[data-script-flow-step="2"]').exists()).toBe(false);

    checkedFlows = [flow];
    await typeInto(view, "\n", source.length);
    await vi.runAllTimersAsync();
    await flushPromises();

    expect(view.find('[data-script-flow-step="2"]').exists()).toBe(true);
    view.unmount();
});

it("keeps the flow of before a problem in view", async () => {
    const view = await editor([], { openKey: "flow" });
    await view.setProps({ compilation: { problems: [{ line: 1, message: "Unknown trigger Nowhere." }], flows: [] } });

    expect(view.find('[data-script-flow-step="2"]').exists()).toBe(true);
    expect(view.get(".cm-script-problem-message").text()).toBe("Unknown trigger Nowhere.");
    view.unmount();
});

it("offers an example while the script is empty", async () => {
    const view = await editor();
    await view.setProps({ script: { id: "s1", actorId: "a1", name: "Review", source: "" } });
    await view.get("[data-script-example]").trigger("click");

    expect(view.get("[data-script-editor] .cm-content").text()).toContain("StopRequested");
    expect(view.find("[data-script-empty]").exists()).toBe(false);
    view.unmount();
});

const ANN = { viewer: "ann", authority: "user" };

async function typeInto(view: Awaited<ReturnType<typeof editor>>, insert: string, from = 0): Promise<void> {
    const typed = EditorView.findFromDOM(view.get(".cm-editor").element as HTMLElement);
    typed?.dispatch({ changes: { from, insert } });
    await flushPromises();
}

const content = (view: Awaited<ReturnType<typeof editor>>) => view.get("[data-script-editor] .cm-content").text();

it("never starts from the text another viewer typed for the same script", async () => {
    keepDraft({ viewer: "bob", authority: "user" }, "s1", "ON BobsText AS event\nEND", source);

    const view = await editor();

    expect(content(view)).not.toContain("BobsText");
    view.unmount();
});

it("keeps what was typed when the saved text changes after the local copy was kept", async () => {
    const view = await editor();
    vi.useFakeTimers();
    await typeInto(view, "ON ");
    await vi.advanceTimersByTimeAsync(700);
    await view.setProps({
        script: { id: "s1", actorId: "a1", name: "Review", source: "ON SessionStarted AS hook\nEND" },
    });

    expect(content(view)).toContain("ON ON PromptSubmitted AS hook");
    expect(view.find("[data-script-offered]").exists()).toBe(true);

    await view.get("[data-script-take-over]").trigger("click");
    await typeInto(view, "\n", 0);
    await view.get("[data-script-save]").trigger("click");

    expect(sent.at(-1)).toMatchObject({ baseSource: "ON SessionStarted AS hook\nEND" });
    expect(draftFor(ANN, "s1")?.base).not.toBe(source);
    view.unmount();
});

it("keeps the text typed after a save was sent and saves it against the saved version", async () => {
    holdUpdates = true;
    const view = await editor();
    await typeInto(view, "\n", source.length);
    await view.get("[data-script-save]").trigger("click");

    await typeInto(view, "-- later\n", 0);
    const saved = `${source}\n`;
    await view.setProps({ script: { id: "s1", actorId: "a1", name: "Review", source: saved } });
    pending[0].onSuccess?.({});
    pending[0].onFinish?.();
    await flushPromises();

    expect(content(view)).toContain("later");
    expect(view.find("[data-script-offered]").exists()).toBe(false);
    expect(view.get("[data-script-status]").text()).toBe("Not saved yet");

    holdUpdates = false;
    await view.get("[data-script-save]").trigger("click");

    expect(sent.at(-1)).toMatchObject({ baseSource: saved });
    view.unmount();
});

it("shows a save over a newer version as a conflict and keeps the typing", async () => {
    holdUpdates = true;
    const view = await editor();
    await typeInto(view, "\n", source.length);
    await view.get("[data-script-save]").trigger("click");
    await view.setProps({
        script: { id: "s1", actorId: "a1", name: "Review", source: "ON SessionStarted AS hook\nEND" },
    });
    pending[0].onError?.();
    pending[0].onFinish?.();
    await flushPromises();

    expect(view.find("[data-script-offered]").exists()).toBe(true);
    expect(content(view)).toContain("PromptSubmitted");
    view.unmount();
});

it("keeps the newest typing when the editor closes at once", async () => {
    const view = await editor();
    await typeInto(view, "-- typed\n", 0);
    view.unmount();

    expect(draftFor(ANN, "s1")?.text).toContain("-- typed");
});
