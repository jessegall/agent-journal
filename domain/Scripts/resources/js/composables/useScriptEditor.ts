import { autocompletion } from "@codemirror/autocomplete";
import { syntaxHighlighting } from "@codemirror/language";
import { EditorSelection, EditorState } from "@codemirror/state";
import { EditorView, type ViewUpdate } from "@codemirror/view";
import { basicSetup } from "codemirror";
import { computed, onBeforeUnmount, onMounted, ref, watch, type ComputedRef } from "vue";
import type { ScriptCompilationData } from "@generated/types/scripts";
import { editorKeys } from "@shared/editorKeys";
import { scriptColors, scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../scriptLanguage";
import { differenceOf, scriptMarks, showChangedLines, showProblems } from "../scriptMarks";

export type ChangedLines = { from: number; to: number };

type ScriptEditorOptions = {
    startText: string;
    vocabulary: ScriptVocabulary;
    problems: ComputedRef<ScriptCompilationData["problems"]>;
    onSave: () => boolean;
    onChange: () => void;
};

export type ScriptEditor = ReturnType<typeof useScriptEditor>;

/**
 * The editor a script is typed in, inside the element of `host`: its text, where the cursor stands, and the lines it
 * marks as a problem or as just changed.
 */
export function useScriptEditor({ startText, vocabulary, problems, onSave, onChange }: ScriptEditorOptions) {
    const host = ref<HTMLElement | null>(null);
    const cursor = ref({ line: 1, column: 1 });
    const text = ref(startText);
    const isEmpty = computed(() => text.value === "");
    let view: EditorView | null = null;

    watch(problems, markProblems);

    onMounted(() => {
        const state = EditorState.create({
            doc: startText,
            extensions: [
                basicSetup,
                scriptHighlighting(vocabulary),
                scriptMarks,
                syntaxHighlighting(scriptColors),
                autocompletion({ override: [scriptCompletion(vocabulary)], icons: false }),
                editorKeys(onSave),
                EditorView.updateListener.of(follow),
            ],
        });

        view = new EditorView({ state, parent: host.value! });
        markProblems();
    });

    onBeforeUnmount(() => view?.destroy());

    function follow(change: ViewUpdate): void {
        const head = change.state.selection.main.head;
        const line = change.state.doc.lineAt(head);

        cursor.value = { line: line.number, column: head - line.from + 1 };
        text.value = change.state.doc.toString();

        if (change.docChanged) onChange();
    }

    /**
     * Puts the text in the editor, changing only what differs, and gives the lines that changed.
     */
    function replaceText(newText: string): ChangedLines | null {
        if (view === null) return null;

        const change = differenceOf(view.state.doc.toString(), newText);
        view.dispatch({ changes: change });
        const changedEnd = change.from + change.insert.length;

        return { from: view.state.doc.lineAt(change.from).number, to: view.state.doc.lineAt(changedEnd).number };
    }

    function markChanged(lines: ChangedLines | null): void {
        view?.dispatch({ effects: showChangedLines.of(lines) });
    }

    function markProblems(): void {
        view?.dispatch({ effects: showProblems.of(problems.value) });
    }

    function hasLine(line: number): boolean {
        return view !== null && line >= 1 && line <= view.state.doc.lines;
    }

    function goToLine(line: number): void {
        if (view === null) return;

        const position = view.state.doc.line(line).from;
        view.dispatch({ selection: EditorSelection.cursor(position), scrollIntoView: true });
        view.focus();
    }

    function insertAtStart(insert: string): void {
        view?.dispatch({ changes: { from: 0, insert } });
        view?.focus();
    }

    return { host, cursor, text, isEmpty, replaceText, markChanged, hasLine, goToLine, insertAtStart };
}
