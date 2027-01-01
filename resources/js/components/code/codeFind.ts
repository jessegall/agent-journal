import { search, SearchQuery, setSearchQuery } from "@codemirror/search";
import type { EditorState, Extension } from "@codemirror/state";
import type { EditorView } from "@codemirror/view";
import { shallowRef, type ShallowRef } from "vue";

/** An open find bar: where it is drawn, over which editor, and numbers that rise with each new text and choice. */
export type OpenFind = { dom: HTMLElement; view: EditorView; texts: ShallowRef<number>; moves: ShallowRef<number> };

/** A match by where it starts and ends. */
export type Match = { from: number; to: number };

/** The most matches that are counted. */
export const MATCHES_MOST = 10_000;

/** Every match of the query in order, up to the most that are counted. */
export function matchesOf(query: SearchQuery, state: EditorState): Match[] {
    const matches: Match[] = [];

    if (!query.valid) return matches;

    const cursor = query.getCursor(state);

    for (let next = cursor.next(); !next.done && matches.length < MATCHES_MOST; next = cursor.next()) {
        matches.push({ from: next.value.from, to: next.value.to });
    }

    return matches;
}

/** Puts the find bar of the journal in place of the one of CodeMirror, and notifies `shown` while it is open. */
export function codeFind(shown: ShallowRef<OpenFind | null>): Extension {
    return search({
        top: true,
        createPanel(view) {
            const open: OpenFind = {
                dom: document.createElement("div"),
                view,
                texts: shallowRef(0),
                moves: shallowRef(0),
            };

            open.dom.className = "code-find";
            shown.value = open;

            return {
                dom: open.dom,
                top: true,
                update: (update) => {
                    if (update.docChanged) open.texts.value++;

                    const isQueried = update.transactions.some((done) =>
                        done.effects.some((e) => e.is(setSearchQuery)),
                    );

                    if (update.selectionSet || isQueried) open.moves.value++;
                },
                destroy: () => {
                    if (shown.value === open) shown.value = null;
                },
            };
        },
    });
}
