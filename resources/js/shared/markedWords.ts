import { Extension, type Editor } from "@tiptap/core";
import type { Node } from "@tiptap/pm/model";
import { Plugin, PluginKey } from "@tiptap/pm/state";
import { Decoration, DecorationSet } from "@tiptap/pm/view";

interface TextRange {
    from: number;
    to: number;
}

interface MarkedWordsState {
    marked: string[];
    pointed: string | null;
}

const KEY = new PluginKey<DecorationSet>("marked words");

/** Where the words first stand in the text, also when they run over more than one block. */
export function findWords(document: Node, words: string): TextRange | undefined {
    const ranges: number[] = [];
    let text = "";

    document.descendants((node, position) => {
        if (node.isTextblock && text !== "") {
            text += "\n";
            ranges.push(position);
        }

        if (!node.isText) return;

        text += node.text;

        for (let index = 0; index < node.nodeSize; index++) ranges.push(position + index);
    });

    const start = words === "" ? -1 : text.indexOf(words);

    return start === -1 ? undefined : { from: ranges[start], to: ranges[start + words.length - 1] + 1 };
}

/** Draws a line under the words a panel is about, without a change of the text. */
export const MarkedWords = Extension.create<object, MarkedWordsState>({
    name: "markedWords",

    addStorage: () => ({ marked: [], pointed: null }),

    addProseMirrorPlugins() {
        const decorationsOf = (document: Node): DecorationSet => {
            const decorations = this.storage.marked.flatMap((words) => {
                const range = findWords(document, words);
                const strength = words === this.storage.pointed ? "marked-words pointed-words" : "marked-words";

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

export function markWords(editor: Editor, marked: string[], pointed: string | null): void {
    const storage = editor.storage as unknown as { markedWords: MarkedWordsState };

    Object.assign(storage.markedWords, { marked, pointed });
    editor.view.dispatch(editor.state.tr.setMeta(KEY, true));
}
