// @vitest-environment happy-dom
import { EditorSelection, EditorState } from "@codemirror/state";
import { EditorView, runScopeHandlers } from "@codemirror/view";
import { afterEach, describe, expect, it } from "vitest";
import { scriptEditorKeys } from "./scriptEditorKeys";

const source = "ON STOP\nYIELD \"Check the tests.\"\nEND";

function editorAtLine(lineNumber: number): EditorView {
    const state = EditorState.create({ doc: source, extensions: scriptEditorKeys() });
    const view = new EditorView({ state, parent: document.body });
    const line = view.state.doc.line(lineNumber);
    view.dispatch({ selection: EditorSelection.cursor(line.from) });

    return view;
}

function press(view: EditorView, init: KeyboardEventInit): boolean {
    return runScopeHandlers(view, new KeyboardEvent("keydown", init), "editor");
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("scriptEditorKeys", () => {
    it("indents the line with Tab instead of moving the focus out", () => {
        const view = editorAtLine(2);

        const handled = press(view, { key: "Tab" });

        expect(handled).toBe(true);
        expect(view.state.doc.line(2).text.startsWith("YIELD")).toBe(false);
        expect(view.state.doc.line(2).text.trimStart()).toBe("YIELD \"Check the tests.\"");
    });

    it("outdents the line again with Shift Tab", () => {
        const view = editorAtLine(2);

        press(view, { key: "Tab" });
        press(view, { key: "Tab", shiftKey: true });

        expect(view.state.doc.line(2).text).toBe("YIELD \"Check the tests.\"");
    });
});
