import { acceptCompletion } from "@codemirror/autocomplete";
import type { Extension, Line } from "@codemirror/state";
import { EditorView, keymap } from "@codemirror/view";

const INDENT = "  ";

/** The lines the selection touches, in their order. */
function selectedLines({ state }: EditorView): Line[] {
    const first = state.doc.lineAt(state.selection.main.from).number;
    const last = state.doc.lineAt(state.selection.main.to).number;

    return Array.from({ length: last - first + 1 }, (_, index) => state.doc.line(first + index));
}

/** Puts an indent at the cursor, or in front of every selected line. */
function indent(view: EditorView): boolean {
    const changes = view.state.selection.main.empty
        ? view.state.replaceSelection(INDENT)
        : { changes: selectedLines(view).map((line) => ({ from: line.from, insert: INDENT })) };
    view.dispatch(changes);

    return true;
}

/** Takes one indent off every selected line, or what there is of it. */
function unindent(view: EditorView): boolean {
    const changes = selectedLines(view).map((line) => {
        const blanks = line.text.length - line.text.trimStart().length;

        return { from: line.from, to: line.from + Math.min(blanks, INDENT.length) };
    });
    view.dispatch({ changes });

    return true;
}

/**
 * The keys of the script editor: Tab takes the suggestion when the list is open and indents otherwise, Shift with Tab
 * goes back, and the save key saves. No key pressed in the editor reaches the page around it.
 */
export function scriptKeys(save: () => boolean): Extension {
    return [
        keymap.of([
            { key: "Tab", run: acceptCompletion },
            { key: "Tab", run: indent, shift: unindent },
            { key: "Mod-s", run: save },
        ]),
        EditorView.domEventObservers({
            keydown: (event) => {
                event.stopPropagation();
            },
        }),
    ];
}
