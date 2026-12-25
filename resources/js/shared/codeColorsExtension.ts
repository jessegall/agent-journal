import { Extension } from "@tiptap/core";
import type { Node as TextNode } from "@tiptap/pm/model";
import { Plugin, PluginKey } from "@tiptap/pm/state";
import { Decoration, DecorationSet } from "@tiptap/pm/view";
import type { Parser } from "@lezer/common";
import { classHighlighter, highlightCode } from "@lezer/highlight";

type Grammars = Readonly<Record<string, Parser>>;

const KEY = new PluginKey<DecorationSet>("codeColors");

/** The meta a transaction carries once the grammars came in, so the code is coloured again. */
const GRAMMARS_LOADED = "codeColorsLoaded";

/**
 * Colours the code blocks of a text in the editor by the language each names. The colours are decorations only, so
 * the text itself, and what is marked or commented on in it, stays as it is; the grammars load once the text holds
 * code, also when it comes after the editor started.
 */
export const CodeColors = Extension.create({
    name: "codeColors",

    addProseMirrorPlugins() {
        let grammars: Grammars | null = null;

        return [
            new Plugin<DecorationSet>({
                key: KEY,
                state: {
                    init: (_, state) => decorationsOf(state.doc, grammars),
                    apply: (transaction, decorations, _, state) =>
                        transaction.docChanged || transaction.getMeta(GRAMMARS_LOADED)
                            ? decorationsOf(state.doc, grammars)
                            : decorations.map(transaction.mapping, transaction.doc),
                },
                props: { decorations: (state) => KEY.getState(state) },
                view: (view) => {
                    let isLoading = false;

                    function loadWhenCoded(): void {
                        if (grammars !== null || isLoading || !hasCode(view.state.doc)) return;

                        isLoading = true;
                        void import("./codeGrammars").then(({ codeGrammars }) => {
                            grammars = codeGrammars;

                            if (!view.isDestroyed) view.dispatch(view.state.tr.setMeta(GRAMMARS_LOADED, true));
                        });
                    }

                    loadWhenCoded();

                    return { update: loadWhenCoded };
                },
            }),
        ];
    },
});

function hasCode(doc: TextNode): boolean {
    let found = false;

    doc.descendants((node) => {
        found ||= node.type.name === "codeBlock";

        return !found;
    });

    return found;
}

function decorationsOf(doc: TextNode, grammars: Grammars | null): DecorationSet {
    if (grammars === null) return DecorationSet.empty;

    const decorations: Decoration[] = [];

    doc.descendants((node, position) => {
        if (node.type.name !== "codeBlock") return true;

        const [language] = String(node.attrs.language ?? "")
            .toLowerCase()
            .split(" ");
        const parser = grammars[language];

        if (parser !== undefined) decorations.push(...colorsOf(node.textContent, parser, position + 1));

        return false;
    });

    return DecorationSet.create(doc, decorations);
}

function colorsOf(code: string, parser: Parser, start: number): Decoration[] {
    const decorations: Decoration[] = [];
    let place = start;

    highlightCode(
        code,
        parser.parse(code),
        classHighlighter,
        (text, classes) => {
            if (classes !== "") decorations.push(Decoration.inline(place, place + text.length, { class: classes }));

            place += text.length;
        },
        () => (place += 1),
    );

    return decorations;
}
