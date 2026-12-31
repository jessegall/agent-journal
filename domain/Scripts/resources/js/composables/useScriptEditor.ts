import { autocompletion } from "@codemirror/autocomplete";
import { EditorSelection } from "@codemirror/state";
import type { EditorView } from "@codemirror/view";
import { computed, ref, shallowRef, watch } from "vue";
import type { CodePlace } from "@components/code/codePlace";
import type { ScriptCompilationData } from "@generated/types/scripts";
import { editorKeys } from "@shared/editorKeys";
import { differenceOf } from "@shared/textDifference";
import { scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../scriptLanguage";
import { scriptMarks, showChangedLines, showProblems } from "../scriptMarks";

export type ChangedLines = { from: number; to: number };

type ScriptEditorOptions = {
    startText: string;
    vocabulary: ScriptVocabulary;
    problems: () => ScriptCompilationData["problems"];
    onSave: () => boolean;
    onChange: () => void;
};

export type ScriptEditor = ReturnType<typeof useScriptEditor>;

/**
 * What a script adds to the code it is typed in: its words, its keys and its marks, with its text, where the cursor
 * stands, and the lines marked as a problem or as just changed.
 */
export function useScriptEditor({ startText, vocabulary, problems, onSave, onChange }: ScriptEditorOptions) {
    const view = shallowRef<EditorView | null>(null);
    const cursor = ref<CodePlace>({ line: 1, column: 1 });
    const text = ref(startText);
    const isEmpty = computed(() => text.value === "");
    const extensions = [
        scriptHighlighting(vocabulary),
        scriptMarks,
        autocompletion({ override: [scriptCompletion(vocabulary)], icons: false }),
        editorKeys(onSave),
    ];

    watch(problems, markProblems);

    function start(opened: EditorView): void {
        view.value = opened;
        markProblems();
    }

    function follow(typed: string): void {
        text.value = typed;
        onChange();
    }

    function place(shown: CodePlace): void {
        cursor.value = shown;
    }

    /**
     * Puts the text in the editor, changing only what differs, and gives the lines that changed.
     */
    function replaceText(newText: string): ChangedLines | null {
        if (view.value === null) {
            text.value = newText;

            return null;
        }

        const change = differenceOf(view.value.state.doc.toString(), newText);
        view.value.dispatch({ changes: change });

        const { doc } = view.value.state;

        return { from: doc.lineAt(change.from).number, to: doc.lineAt(change.from + change.insert.length).number };
    }

    function markChanged(lines: ChangedLines | null): void {
        view.value?.dispatch({ effects: showChangedLines.of(lines) });
    }

    function markProblems(): void {
        view.value?.dispatch({ effects: showProblems.of(problems()) });
    }

    function hasLine(line: number): boolean {
        return view.value !== null && line >= 1 && line <= view.value.state.doc.lines;
    }

    function goToLine(line: number): void {
        if (view.value === null) return;

        const position = view.value.state.doc.line(line).from;
        view.value.dispatch({ selection: EditorSelection.cursor(position), scrollIntoView: true });
        view.value.focus();
    }

    function insertAtStart(insert: string): void {
        view.value?.dispatch({ changes: { from: 0, insert } });
        view.value?.focus();
    }

    return {
        extensions,
        start,
        follow,
        place,
        cursor,
        text,
        isEmpty,
        replaceText,
        markChanged,
        hasLine,
        goToLine,
        insertAtStart,
    };
}
