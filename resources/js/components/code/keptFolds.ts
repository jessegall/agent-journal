import { foldedRanges, foldEffect } from "@codemirror/language";
import { ChangeSet } from "@codemirror/state";
import type { EditorView } from "@codemirror/view";
import { differenceOf } from "@shared/textDifference";
import type { FoldRange } from "./importFolds";

/** What was folded in a file that was shown, and the text it was folded in. */
type KeptFolds = { text: string; ranges: FoldRange[] };

const kept = new Map<string, KeptFolds>();

/** The name the folds of a file are kept under: the address of its editor and its path. */
export function foldsKey(scope: string, path: string): string {
    return JSON.stringify([scope, path]);
}

/** Keeps what is folded in the editor now. */
export function keepFolds(key: string, view: EditorView): void {
    const ranges: FoldRange[] = [];

    foldedRanges(view.state).between(0, view.state.doc.length, (from, to) => {
        ranges.push({ from, to });
    });

    kept.set(key, { text: view.state.doc.toString(), ranges });
}

/** Folds again what was folded when the file was last shown; false for a file that was not shown yet. */
export function restoreFolds(key: string, view: EditorView): boolean {
    const folds = kept.get(key);

    if (folds === undefined) return false;

    const text = view.state.doc.toString();
    const changes =
        text === folds.text ? null : ChangeSet.of(differenceOf(folds.text, text), folds.text.length);
    const effects = folds.ranges.flatMap(({ from, to }) => {
        const range = changes === null ? { from, to } : { from: changes.mapPos(from, 1), to: changes.mapPos(to, -1) };

        return range.from < range.to ? [foldEffect.of(range)] : [];
    });

    if (effects.length > 0) view.dispatch({ effects });

    return true;
}

/** Forgets the folds of every file of the editor that has no tab. */
export function forgetClosedFolds(scope: string, tabs: readonly string[]): void {
    const open = new Set(tabs.map((path) => foldsKey(scope, path)));
    const ofScope = foldsKey(scope, "").slice(0, -'""]'.length);

    for (const key of [...kept.keys()]) {
        if (key.startsWith(ofScope) && !open.has(key)) kept.delete(key);
    }
}
