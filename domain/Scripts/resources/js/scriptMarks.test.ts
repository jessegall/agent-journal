// @vitest-environment happy-dom
import { EditorState } from "@codemirror/state";
import { EditorView } from "@codemirror/view";
import { afterEach, expect, it } from "vitest";
import { differenceOf, scriptMarks, showChangedLines, showProblems } from "./scriptMarks";

function editorOf(doc: string): EditorView {
    return new EditorView({ state: EditorState.create({ doc, extensions: [scriptMarks] }), parent: document.body });
}

afterEach(() => {
    document.body.innerHTML = "";
});

it("shows the message of a problem under the line the cursor is on", () => {
    const view = editorOf("ON Nowhere AS event\nEND");
    view.dispatch({
        effects: showProblems.of([{ line: 1, column: 1, length: 0, message: "Unknown trigger Nowhere.", fix: null }]),
    });
    expect(view.dom.querySelector(".cm-script-problem-message")?.textContent).toBe("Unknown trigger Nowhere.");

    view.dispatch({ selection: { anchor: view.state.doc.line(2).from } });
    expect(view.dom.querySelector(".cm-script-problem-message")).toBeNull();
});

it("leaves out a problem on a line that is gone", () => {
    const view = editorOf("END");

    expect(() =>
        view.dispatch({ effects: showProblems.of([{ line: 9, column: 1, length: 0, message: "Gone.", fix: null }]) }),
    ).not.toThrow();
});

it("marks the lines someone else changed until the viewer types", () => {
    const view = editorOf('ON StopRequested AS hook\n  SEND "a"\nEND');
    view.dispatch({ effects: showChangedLines.of({ from: 2, to: 2 }) });
    expect(view.dom.querySelectorAll(".cm-script-changed")).toHaveLength(1);

    view.dispatch({ changes: { from: 0, insert: " " } });
    expect(view.dom.querySelectorAll(".cm-script-changed")).toHaveLength(0);
});

it("finds the smallest part that differs", () => {
    expect(differenceOf("one two three", "one four three")).toEqual({ from: 4, to: 7, insert: "four" });
    expect(differenceOf("aa", "aaa")).toEqual({ from: 2, to: 2, insert: "a" });
    expect(differenceOf("same", "same")).toEqual({ from: 4, to: 4, insert: "" });
});
