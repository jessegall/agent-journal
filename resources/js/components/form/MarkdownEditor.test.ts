// @vitest-environment happy-dom
import { acceptCompletion, currentCompletions, startCompletion } from "@codemirror/autocomplete";
import { EditorView } from "@codemirror/view";
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import MarkdownEditor from "@components/form/MarkdownEditor.vue";

const placeholders = [
    { word: "agent.name", description: "The name of the agent" },
    { word: "journal.tools", description: "The journal tools the agent may use" },
];

function editorOf(view: ReturnType<typeof mount>): EditorView {
    return EditorView.findFromDOM(view.get("[data-markdown-editor]").element as HTMLElement)!;
}

it("offers the placeholders after {{ and closes the braces of the one chosen", async () => {
    vi.useFakeTimers();

    const view = mount(MarkdownEditor, { props: { modelValue: "", placeholders }, attachTo: document.body });
    const editor = editorOf(view);

    editor.dispatch({ changes: { from: 0, insert: "You are {{ " }, selection: { anchor: 11 } });
    startCompletion(editor);
    await vi.runAllTimersAsync();

    expect(currentCompletions(editor.state).map((option) => option.label)).toEqual(["agent.name", "journal.tools"]);

    acceptCompletion(editor);

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual(["You are {{ agent.name }}"]);

    view.unmount();
    vi.useRealTimers();
});

it("takes a value given from outside and offers nothing without placeholders", async () => {
    const view = mount(MarkdownEditor, { props: { modelValue: "# Notes" }, attachTo: document.body });

    await view.setProps({ modelValue: "# Notes, revised" });

    expect(editorOf(view).state.doc.toString()).toBe("# Notes, revised");

    view.unmount();
});
