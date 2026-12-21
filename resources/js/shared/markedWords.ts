import { Extension, type Editor } from "@tiptap/core";
import type { Node } from "@tiptap/pm/model";
import { Plugin, PluginKey } from "@tiptap/pm/state";
import { Decoration, DecorationSet } from "@tiptap/pm/view";
import { findQuote, PlainText, quoteBetween, type QuotedWords } from "@shared/quotedWords";

interface TextRange {
    from: number;
    to: number;
}

interface MarkedWordsState {
    marked: QuotedWords[];
    pointed: string | null;
}

const KEY = new PluginKey<DecorationSet>("marked words");

/** The text of the document on one line, each letter with its place in the document. */
function plainTextOf(document: Node): PlainText<number> {
    const plain = new PlainText<number>();

    document.descendants((node, position) => {
        if (node.isTextblock) plain.endBlock();
        if (node.isText) plain.add(node.text ?? "", (offset) => position + offset);
    });

    return plain;
}

/** Where the quoted words stand in the document now, also when they run over more than one block. */
export function findWords(document: Node, quoted: QuotedWords): TextRange | undefined {
    const { text, places } = plainTextOf(document);
    const place = findQuote(text, quoted);

    return place === null ? undefined : { from: places[place.start], to: places[place.end - 1] + 1 };
}

/** The words of the document between two places; none when nothing but white space stands there. */
export function wordsBetween(document: Node, from: number, to: number): QuotedWords | null {
    const { text, places } = plainTextOf(document);
    const start = places.findIndex((place) => place >= from);
    const end = places.findLastIndex((place) => place < to) + 1;

    return start === -1 ? null : quoteBetween(text, start, end);
}

/** Draws a line under the words a panel is about, without a change of the text. */
export const MarkedWords = Extension.create<object, MarkedWordsState>({
    name: "markedWords",

    addStorage: () => ({ marked: [], pointed: null }),

    addProseMirrorPlugins() {
        const decorationsOf = (document: Node): DecorationSet => {
            const decorations = this.storage.marked.flatMap((quoted) => {
                const range = findWords(document, quoted);
                const strength = quoted.words === this.storage.pointed ? "marked-words pointed-words" : "marked-words";

                return range ? [Decoration.inline(range.from, range.to, { class: strength })] : [];
            });

            return DecorationSet.create(document, decorations);
        };

        return [
            new Plugin({
                key: KEY,
                state: {
                    init: (_, state) => decorationsOf(state.doc),
                    apply: (transaction, before) =>
                        transaction.docChanged || transaction.getMeta(KEY) ? decorationsOf(transaction.doc) : before,
                },
                props: { decorations: (state) => KEY.getState(state) },
            }),
        ];
    },
});

export function markWords(editor: Editor, marked: QuotedWords[], pointed: string | null): void {
    const storage = editor.storage as unknown as { markedWords: MarkedWordsState };

    Object.assign(storage.markedWords, { marked, pointed });
    editor.view.dispatch(editor.state.tr.setMeta(KEY, true));
}
