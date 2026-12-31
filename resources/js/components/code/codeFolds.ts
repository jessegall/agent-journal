import {
    codeFolding,
    ensureSyntaxTree,
    foldedRanges,
    foldEffect,
    foldGutter,
    foldService,
    syntaxTree,
    unfoldEffect,
} from "@codemirror/language";
import { EditorState, type Extension, type StateEffect } from "@codemirror/state";
import type { EditorView } from "@codemirror/view";
import { translate } from "@shared/translate";
import { SHAPES } from "@components/icon/iconShapes";
import { IMPORT_RULES, importRun, type FoldRange, type ImportRule } from "./importFolds";
import { indentedBlock } from "./indentFolds";
import type { LineLook } from "./lineLook";

/** The languages without a syntax tree whose blocks show in their indentation. */
const INDENTED = new Set(
    "py python rb ruby rs rust go java kt kotlin swift c h cpp hpp cs csharp css scss less html htm xml svg".split(" "),
);

/** The most lines from the top in which imports are folded as a file opens. */
const HEAD_LINES = 2_000;
const PARSE_BEYOND = 10_000;
const PARSE_MILLISECONDS = 200;

/** The arrows beside the blocks that fold, the dots in place of a folded block, and their names. */
export function codeFolds(): Extension {
    return [
        codeFolding({ placeholderDOM: dotsButton }),
        foldGutter({ markerDOM: arrow }),
        EditorState.phrases.of({
            "Folded lines": translate("core.frontend.code.fold.folded"),
            "Unfolded lines": translate("core.frontend.code.fold.unfolded"),
            to: translate("core.frontend.code.fold.through"),
        }),
        EditorState.transactionExtender.of((transaction) => {
            // A match of the find bar is shown, also one that ends where a folded block ends.
            if (!transaction.isUserEvent("select.search") || transaction.selection === undefined) return null;

            const { from, to } = transaction.selection.main;
            const effects: StateEffect<FoldRange>[] = [];

            foldedRanges(transaction.startState).between(from, to, (foldFrom, foldTo) => {
                if (from <= foldTo && to > foldFrom) effects.push(unfoldEffect.of({ from: foldFrom, to: foldTo }));
            });

            return { effects };
        }),
    ];
}

/** What folds in a language beside what its syntax tree knows: its imports, and indented blocks without a tree. */
export function foldsOfLanguage(name: string): Extension {
    const language = name.toLowerCase();
    const rule = IMPORT_RULES[language];

    return [
        rule === undefined ? [] : foldService.of((state, lineStart) => importRun(state, rule, lineStart)),
        INDENTED.has(language) ? foldService.of((state, lineStart) => indentedBlock(state.doc, lineStart)) : [],
    ];
}

/** Folds each run of imports near the top of the file, parsing no further than the last import line needs. */
export function foldImports(view: EditorView, name: string): void {
    const rule = IMPORT_RULES[name.toLowerCase()];

    if (rule === undefined) return;

    const ranges = importRuns(view.state, rule);

    if (ranges.length > 0) view.dispatch({ effects: ranges.map((range) => foldEffect.of(range)) });
}

/** The range of each run of imports that starts near the top. */
function importRuns(state: EditorState, rule: ImportRule): FoldRange[] {
    const starts: number[] = [];
    let end = 0;

    for (let number = 1; number <= Math.min(state.doc.lines, HEAD_LINES); number++) {
        const line = state.doc.line(number);

        if (!rule.starts.test(line.text)) continue;

        starts.push(line.from);
        end = line.to;
    }

    if (starts.length === 0) return [];

    const upTo = Math.min(state.doc.length, end + PARSE_BEYOND);
    const tree =
        rule.node === undefined
            ? syntaxTree(state)
            : (ensureSyntaxTree(state, upTo, PARSE_MILLISECONDS) ?? syntaxTree(state));

    return starts.flatMap((start) => importRun(state, rule, start, tree) ?? []);
}

/** Opens every folded block that holds one of the lines. */
export function openLines(view: EditorView, first: number, last = first): void {
    const { doc } = view.state;

    if (first < 1 || first > doc.lines) return;

    const effects: StateEffect<FoldRange>[] = [];
    const from = doc.line(first).from;
    const to = doc.line(Math.min(Math.max(first, last), doc.lines)).to;

    foldedRanges(view.state).between(from, to, (foldFrom, foldTo) => {
        effects.push(unfoldEffect.of({ from: foldFrom, to: foldTo }));
    });

    if (effects.length > 0) view.dispatch({ effects });
}

/**
 * The looks of the lines, with the dots and counts of a folded block on the line it shows as: the dot on its first line,
 * the count after its dots, or at its number where counts stand there.
 */
export function looksThroughFolds(
    state: EditorState,
    looks: ReadonlyMap<number, LineLook>,
    countsAtNumbers: boolean,
): Map<number, LineLook> {
    const shown = new Map(looks);
    const marked = [...looks]
        .filter(([number, { dot, count }]) => (dot ?? count) !== undefined && number >= 1 && number <= state.doc.lines)
        .sort(([first], [second]) => first - second);
    const hidden = marked.flatMap(([number, look]) => {
        const block = foldAround(state, number);

        return block === null ? [] : [{ number, block, ...look }];
    });

    // Cleared before any is moved, as a mark may move onto a line that had one of its own.
    for (const { number } of hidden) shown.set(number, { ...shown.get(number), dot: undefined, count: undefined });

    for (const { number, block, dot, count } of hidden) {
        if (dot !== undefined) {
            const onto = shown.get(block.first);

            shown.set(block.first, { ...onto, dot: onto?.dot === "full" ? "full" : dot });
        }

        if (count === undefined) continue;

        const at = countsAtNumbers ? block.first : block.last;
        const onto = shown.get(at);
        const counted =
            onto?.count === undefined
                ? { ...count, line: number }
                : {
                      ...onto.count,
                      number: onto.count.number + count.number,
                      label: `${onto.count.label}, ${count.label}`,
                  };

        shown.set(at, { ...onto, count: counted });
    }

    return shown;
}

/** The first and last line of the folded block the line is part of; none for a line in the open. */
function foldAround(state: EditorState, number: number): { first: number; last: number } | null {
    const { from, to } = state.doc.line(number);
    let block: { first: number; last: number } | null = null;

    foldedRanges(state).between(from, to, (foldFrom, foldTo) => {
        block ??= { first: state.doc.lineAt(foldFrom).number, last: state.doc.lineAt(foldTo).number };
    });

    return block;
}

/** The journal's arrow beside a line that folds, down while its block is open. */
function arrow(isOpen: boolean): HTMLElement {
    const mark = document.createElement("span");

    mark.className = "code-fold-arrow";
    mark.dataset.fold = isOpen ? "open" : "folded";
    mark.title = translate(isOpen ? "core.frontend.code.fold.fold" : "core.frontend.code.fold.unfold");
    mark.innerHTML =
        '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" ' +
        `stroke-linejoin="round" aria-hidden="true">${SHAPES[isOpen ? "chevron-down" : "chevron"]}</svg>`;

    return mark;
}

/** The dots in place of a folded block, as a button that opens it. */
function dotsButton(_view: EditorView, open: (event: Event) => void): HTMLElement {
    const button = document.createElement("button");

    button.type = "button";
    button.className = "cm-foldPlaceholder";
    button.textContent = "...";
    button.title = translate("core.frontend.code.fold.unfold");
    button.setAttribute("aria-label", button.title);
    button.onclick = open;

    return button;
}
