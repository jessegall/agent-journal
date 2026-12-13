// @vitest-environment happy-dom
import { afterEach, expect, it, vi } from "vitest";
import { EditorSelection, EditorState } from "@codemirror/state";
import { EditorView } from "@codemirror/view";
import { editorKeys } from "@shared/editorKeys";

const source = 'ON StopRequested\nYIELD "Done."\nEND';

function editor(anchor: number, head = anchor, doc = source): EditorView {
    const selection = EditorSelection.single(anchor, head);
    const state = EditorState.create({ doc, selection, extensions: editorKeys(() => true) });

    return new EditorView({ state, parent: document.body });
}

function press(view: EditorView, key: string, shiftKey = false): KeyboardEvent {
    const event = new KeyboardEvent("keydown", {
        key,
        keyCode: key === "Tab" ? 9 : key.toUpperCase().charCodeAt(0),
        shiftKey,
        bubbles: true,
        cancelable: true,
    });
    view.contentDOM.dispatchEvent(event);

    return event;
}

afterEach(() => {
    document.body.innerHTML = "";
});

it("indents at the cursor with Tab, which keeps the focus in the editor", () => {
    const view = editor(17);
    const event = press(view, "Tab");

    expect(view.state.doc.line(2).text).toBe('  YIELD "Done."');
    expect(view.state.selection.main.head).toBe(19);
    expect(event.defaultPrevented).toBe(true);
});

it("indents every selected line, and takes the indent off again with Shift", () => {
    const view = editor(0, source.length);
    press(view, "Tab");
    expect(view.state.doc.toString()).toBe('  ON StopRequested\n  YIELD "Done."\n  END');

    press(view, "Tab", true);
    press(view, "Tab", true);
    expect(view.state.doc.toString()).toBe(source);
});

it("keeps every key from the page around it", () => {
    const heard = vi.fn();
    window.addEventListener("keydown", heard);
    const view = editor(0);
    press(view, "Tab");
    press(view, "k");
    window.removeEventListener("keydown", heard);

    expect(heard).not.toHaveBeenCalled();
});
