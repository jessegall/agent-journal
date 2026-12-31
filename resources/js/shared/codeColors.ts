import type { Language } from "@codemirror/language";
import type { Parser } from "@lezer/common";
import { classHighlighter, highlightCode } from "@lezer/highlight";

/** The code blocks of a rendered text that name their language and are not coloured yet. */
const UNCOLORED = 'pre > code[class*="language-"]:not([data-colored])';

/**
 * Colours each code block of a rendered text by the grammar of the language it names. The words stay the same text in
 * the same order, only wrapped in spans, so words marked or commented on are found as before; a language without a
 * grammar stays plain.
 */
export async function colorCode(root: HTMLElement): Promise<void> {
    const blocks = [...root.querySelectorAll<HTMLElement>(UNCOLORED)];

    if (blocks.length === 0) return;

    const { codeGrammars } = await import("./codeGrammars");

    for (const block of blocks) {
        const parser = codeGrammars[languageOf(block)];

        block.dataset.colored = "";

        if (parser !== undefined) block.replaceChildren(coloredText(block.textContent ?? "", parser));
    }
}

/** A piece of a coloured line: its text, and the classes its colour hangs on, empty for a plain one. */
export type CodePiece = { text: string; classes: string };

/** Files whose name says their language without an ending, or with more than its last one. */
const NAMED_FILES: readonly [RegExp, string][] = [
    [/^(dockerfile|containerfile)(\..+)?$/i, "dockerfile"],
    [/^\.env\.example$/i, "ini"],
    [/\.blade\.php$/i, "html"],
];

/** The name of the grammar of a file: the ending of its name, empty for a name without one. */
export function languageOfFile(fileName: string): string {
    const name = fileName.slice(fileName.lastIndexOf("/") + 1);
    const named = NAMED_FILES.find(([pattern]) => pattern.test(name));

    if (named !== undefined) return named[1];

    return name.includes(".") ? name.slice(name.lastIndexOf(".") + 1) : "";
}

/** The lines of code in coloured pieces, by the grammar of the language; plain ones without a grammar. */
export async function coloredLines(code: string, language: string): Promise<CodePiece[][]> {
    const { codeGrammars } = await import("./codeGrammars");
    const parser = codeGrammars[language.toLowerCase()];

    if (parser === undefined) return plainLines(code);

    const lines: CodePiece[][] = [[]];

    highlightCode(
        code,
        parser.parse(code),
        classHighlighter,
        (text, classes) => lines.at(-1)?.push({ text, classes }),
        () => lines.push([]),
    );

    return lines;
}

/** The language of this name for a whole file; none without a grammar for it. */
export async function languageNamed(name: string): Promise<Language | null> {
    if (name === "") return null;

    const { codeLanguages } = await import("./codeGrammars");

    return codeLanguages[name.toLowerCase()] ?? null;
}

/** The lines of a code without any colour. */
export function plainLines(code: string): CodePiece[][] {
    return code.split("\n").map((text) => [{ text, classes: "" }]);
}

function languageOf(block: HTMLElement): string {
    const named = [...block.classList].find((name) => name.startsWith("language-")) ?? "";

    return named.slice("language-".length).toLowerCase();
}

function coloredText(code: string, parser: Parser): DocumentFragment {
    const fragment = document.createDocumentFragment();

    highlightCode(
        code,
        parser.parse(code),
        classHighlighter,
        (text, classes) => fragment.append(classes === "" ? text : spanOf(text, classes)),
        () => fragment.append("\n"),
    );

    return fragment;
}

function spanOf(text: string, classes: string): HTMLSpanElement {
    const span = document.createElement("span");

    span.className = classes;
    span.textContent = text;

    return span;
}
