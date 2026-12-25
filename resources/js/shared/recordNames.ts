import { Extension } from "@tiptap/core";
import type { Node as TextNode } from "@tiptap/pm/model";
import { Plugin, PluginKey } from "@tiptap/pm/state";
import { Decoration, DecorationSet } from "@tiptap/pm/view";
import type { RecordNameData } from "@/generated/types/core";

export type RecordNamesByReference = Record<string, RecordNameData>;

interface RecordNamesOptions {
    names: () => RecordNamesByReference;
}

const KEY = new PluginKey<DecorationSet>("record names");
const REFERENCE = /\b\w+:[0-9a-z]{26}\b/gi;

/**
 * Shows each record a text in the editor names by its id by its number, linked to its page. The text itself keeps the id;
 * code is left as it is, but for an id that is all there is between its marks.
 */
export const RecordNames = Extension.create<RecordNamesOptions>({
    name: "recordNames",

    addOptions: () => ({ names: () => ({}) }),

    addProseMirrorPlugins() {
        const { names } = this.options;

        return [
            new Plugin<DecorationSet>({
                key: KEY,
                state: {
                    init: (_, state) => decorationsOf(state.doc, names()),
                    apply: (transaction, before) =>
                        transaction.docChanged ? decorationsOf(transaction.doc, names()) : before,
                },
                props: { decorations: (state) => KEY.getState(state) },
            }),
        ];
    },
});

function decorationsOf(text: TextNode, names: RecordNamesByReference): DecorationSet {
    const decorations: Decoration[] = [];

    text.descendants((node, position) => {
        if (node.type.name === "codeBlock") return false;

        for (const written of node.isText ? (node.text ?? "").matchAll(REFERENCE) : []) {
            const name = names[written[0].toLowerCase()];
            const isWithinCode = node.marks.some(({ type }) => type.name === "code") && written[0] !== node.text;

            if (name === undefined || isWithinCode) continue;

            const from = position + written.index;

            decorations.push(
                Decoration.widget(from, () => elementOf(name), { key: `${written[0]} ${name.label}` }),
                Decoration.inline(from, from + written[0].length, { class: "hidden" }),
            );
        }

        return true;
    });

    return DecorationSet.create(text, decorations);
}

function elementOf({ label, href }: RecordNameData): HTMLElement {
    if (href === null) return Object.assign(document.createElement("span"), { textContent: label });

    return Object.assign(document.createElement("a"), { textContent: label, href });
}
