import { StateEffect, StateField, type EditorState, type Extension, type Range } from "@codemirror/state";
import {
    Decoration,
    EditorView,
    GutterMarker,
    gutterLineClass,
    WidgetType,
    type DecorationSet,
} from "@codemirror/view";
import { RangeSet } from "@codemirror/state";
import type { ScriptFixData, ScriptProblemData } from "@generated/types/scripts";

/** The problems of the last check, each shown at its line. */
export const showProblems = StateEffect.define<ScriptProblemData[]>();

/** The lines, first and last, that someone else just changed; none once the viewer types. */
export const showChangedLines = StateEffect.define<{ from: number; to: number } | null>();

/**
 * The edit a fix makes, as a change of the text: column 0 writes at the end of the line.
 */
export function changeOf(state: EditorState, fix: ScriptFixData): { from: number; to: number; insert: string } {
    const line = state.doc.line(Math.min(Math.max(fix.line, 1), state.doc.lines));
    const from = fix.column === 0 ? line.to : Math.min(line.from + fix.column - 1, state.doc.length);
    const to = Math.min(from + fix.length, state.doc.length);

    return { from, to, insert: fix.text };
}

class ProblemMessage extends WidgetType {
    constructor(
        private readonly message: string,
        private readonly fix: ScriptFixData | null,
    ) {
        super();
    }

    eq(other: ProblemMessage): boolean {
        return other.message === this.message && other.fix?.text === this.fix?.text;
    }

    toDOM(view: EditorView): HTMLElement {
        const line = document.createElement("div");
        const message = document.createElement("p");
        line.className = "cm-script-problem-message";
        message.textContent = this.message;
        line.append(message);

        if (this.fix !== null) {
            const fix = this.fix;
            const button = document.createElement("button");
            button.type = "button";
            button.className = "cm-script-problem-fix";
            button.textContent = fix.label;
            button.dataset.scriptFix = "";
            button.addEventListener("mousedown", (event) => {
                event.preventDefault();
                view.dispatch({ changes: changeOf(view.state, fix) });
            });
            line.append(button);
        }

        return line;
    }
}

class LineMark extends GutterMarker {
    constructor(readonly elementClass: string) {
        super();
    }
}

const problemMark = new LineMark("cm-script-problem-line");
const changedMark = new LineMark("cm-script-changed-line");

const problems = StateField.define<ScriptProblemData[]>({
    create: () => [],
    update: (shown, transaction) =>
        transaction.effects.reduce((latest, effect) => (effect.is(showProblems) ? effect.value : latest), shown),
});

/** Whether the text is still the one the problems were found in, so their fixes still fit it. */
const isTextChecked = StateField.define<boolean>({
    create: () => false,
    update(checked, transaction) {
        if (transaction.effects.some((effect) => effect.is(showProblems))) return true;

        return transaction.docChanged ? false : checked;
    },
});

const problemWords = Decoration.mark({ class: "cm-script-problem-words" });

const changedLines = StateField.define<{ from: number; to: number } | null>({
    create: () => null,
    update(shown, transaction) {
        const effect = transaction.effects.find((candidate) => candidate.is(showChangedLines));

        if (effect !== undefined) return effect.value as { from: number; to: number } | null;

        return transaction.docChanged ? null : shown;
    },
});

function linesOf(state: EditorState, from: number, to: number): number[] {
    const last = Math.min(to, state.doc.lines);

    return Array.from({ length: Math.max(0, last - from + 1) }, (_, index) => from + index);
}

function problemLines(state: EditorState): number[] {
    const lines = state.field(problems).map((problem) => problem.line);

    return [...new Set(lines)].filter((line) => line > 0 && line <= state.doc.lines);
}

function decorationsOf(state: EditorState): DecorationSet {
    const changed = state.field(changedLines);
    const cursorLine = state.doc.lineAt(state.selection.main.head).number;
    const marks: Range<Decoration>[] = [];

    if (changed !== null) {
        for (const line of linesOf(state, changed.from, changed.to)) {
            marks.push(Decoration.line({ class: "cm-script-changed" }).range(state.doc.line(line).from));
        }
    }

    for (const found of state.field(problems)) {
        const isInText = found.length > 0 && found.line >= 1 && found.line <= state.doc.lines;

        if (!isInText) continue;

        const line = state.doc.line(found.line);
        const from = Math.min(line.from + found.column - 1, line.to);
        const to = Math.min(from + found.length, line.to);

        if (to > from) marks.push(problemWords.range(from, to));
    }

    const problem = state.field(problems).find((candidate) => candidate.line === cursorLine);

    if (problem !== undefined) {
        const fix = state.field(isTextChecked) ? (problem.fix ?? null) : null;
        const widget = new ProblemMessage(problem.message, fix);
        marks.push(Decoration.widget({ widget, block: true, side: 1 }).range(state.doc.line(cursorLine).to));
    }

    return Decoration.set(marks, true);
}

function gutterMarksOf(state: EditorState): RangeSet<GutterMarker> {
    const changed = state.field(changedLines);
    const changedNumbers = changed === null ? [] : linesOf(state, changed.from, changed.to);
    const marks = [
        ...problemLines(state).map((line) => problemMark.range(state.doc.line(line).from)),
        ...changedNumbers.map((line) => changedMark.range(state.doc.line(line).from)),
    ];

    return RangeSet.of(marks, true);
}

/**
 * The marks in a script's text: a dot at each line with a problem, its message under the line the cursor is on, and the
 * lines someone else just changed.
 */
export const scriptMarks: Extension = [
    problems,
    isTextChecked,
    changedLines,
    EditorView.decorations.compute([problems, changedLines, "doc", "selection"], decorationsOf),
    gutterLineClass.compute([problems, changedLines, "doc"], gutterMarksOf),
];

/** The smallest part that differs between two texts: from where to where in the old one, and what stands there now. */
export function differenceOf(before: string, after: string): { from: number; to: number; insert: string } {
    const shortest = Math.min(before.length, after.length);
    let start = 0;
    while (start < shortest && before[start] === after[start]) start++;
    let end = 0;
    while (end < shortest - start && before[before.length - 1 - end] === after[after.length - 1 - end]) end++;

    return { from: start, to: before.length - end, insert: after.slice(start, after.length - end) };
}
