import { acceptCompletion } from "@codemirror/autocomplete";
import { indentWithTab } from "@codemirror/commands";
import { Prec, type Extension } from "@codemirror/state";
import { keymap } from "@codemirror/view";

// The script editor's keys: Tab takes an open completion, and otherwise indents as in any code editor, with Shift Tab
// outdenting; Escape then Tab still moves the focus on.
export function scriptEditorKeys(): Extension[] {
    return [Prec.highest(keymap.of([{ key: "Tab", run: acceptCompletion }])), keymap.of([indentWithTab])];
}
