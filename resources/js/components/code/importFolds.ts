import { syntaxTree } from "@codemirror/language";
import type { EditorState, Text } from "@codemirror/state";
import type { SyntaxNode, Tree } from "@lezer/common";

/** A range that folds away, by its positions in the text. */
export type FoldRange = { from: number; to: number };

/**
 * How the imports of a language are found: the words an import line starts with, and the node of an import where the
 * language has a syntax tree.
 */
export type ImportRule = { starts: RegExp; node?: string };

const SCRIPT: ImportRule = { starts: /^\s*import\b(?!\s*[(.])\s*/, node: "ImportDeclaration" };
const PHP: ImportRule = { starts: /^\s*use\s+/, node: "NamespaceUseDeclaration" };
const PYTHON: ImportRule = { starts: /^\s*(?:import|from(?=\s+\S+\s+import\b))\s+/ };
const JAVA: ImportRule = { starts: /^\s*import\s+/ };
const GO: ImportRule = { starts: /^\s*import\b\s*/ };
const RUST: ImportRule = { starts: /^\s*(?:pub(?:\([a-z]+\))?\s+)?use\s+/ };
const CSHARP: ImportRule = { starts: /^\s*(?:global\s+)?using\s+(?=(?:static\s+)?[\w.]+\s*(?:=[^;]*)?;)/ };
const C: ImportRule = { starts: /^\s*#\s*include\s*/ };

/** The rule of each language that has imports, by every name it goes by. */
export const IMPORT_RULES: Readonly<Record<string, ImportRule>> = {
    php: PHP,
    ts: SCRIPT,
    mts: SCRIPT,
    cts: SCRIPT,
    typescript: SCRIPT,
    tsx: SCRIPT,
    js: SCRIPT,
    mjs: SCRIPT,
    cjs: SCRIPT,
    jsx: SCRIPT,
    javascript: SCRIPT,
    vue: SCRIPT,
    py: PYTHON,
    python: PYTHON,
    java: JAVA,
    kt: JAVA,
    kotlin: JAVA,
    swift: JAVA,
    go: GO,
    rs: RUST,
    rust: RUST,
    cs: CSHARP,
    csharp: CSHARP,
    c: C,
    h: C,
    cpp: C,
    hpp: C,
};

/** The most lines one import statement is followed over. */
const LONGEST_STATEMENT = 500;
const SKIPPED = /^\s*(?:$|\/\/|\/\*.*\*\/\s*$|#(?!\s*include))/;

/** The run of two or more imports that starts on the line, folded behind its first word; none elsewhere. */
export function importRun(
    state: EditorState,
    rule: ImportRule,
    lineStart: number,
    tree: Tree = syntaxTree(state),
): FoldRange | null {
    const line = state.doc.lineAt(lineStart);
    const found = rule.starts.exec(line.text);

    if (found === null) return null;

    const from = line.from + found[0].length;
    const to = rule.node === undefined ? lastByLines(state.doc, rule, line.number) : lastByTree(tree, rule.node, line);

    return to === null || to <= from ? null : { from, to };
}

function lastByTree(tree: Tree, name: string, line: { from: number; text: string }): number | null {
    const start = line.from + line.text.length - line.text.trimStart().length;
    let node: SyntaxNode | null = tree.resolveInner(start, 1);

    while (node !== null && node.name !== name) node = node.parent;

    if (node === null || node.from !== start || siblingOf(node, "prevSibling")?.name === name) return null;

    let last = node;
    let count = 1;

    for (let next = siblingOf(node, "nextSibling"); next?.name === name; next = siblingOf(next, "nextSibling")) {
        last = next;
        count++;
    }

    return count > 1 ? last.to : null;
}

/** The sibling on that side, past any comments. */
function siblingOf(node: SyntaxNode, side: "prevSibling" | "nextSibling"): SyntaxNode | null {
    let found = node[side];

    while (found !== null && found.name.endsWith("Comment")) found = found[side];

    return found;
}

function lastByLines(doc: Text, rule: ImportRule, first: number): number | null {
    if (followsImport(doc, rule, first)) return null;

    let last = endOfStatement(doc, first);
    let count = entriesOf(doc, first, last);

    for (let next = significantFrom(doc, last + 1, 1); next !== null; next = significantFrom(doc, last + 1, 1)) {
        if (!rule.starts.test(doc.line(next).text)) break;

        last = endOfStatement(doc, next);
        count += entriesOf(doc, next, last);
    }

    return count > 1 ? doc.line(last).to : null;
}

function followsImport(doc: Text, rule: ImportRule, first: number): boolean {
    const before = significantFrom(doc, first - 1, -1);

    if (before === null) return false;

    for (let number = before; number >= Math.max(1, before - LONGEST_STATEMENT); number--) {
        if (rule.starts.test(doc.line(number).text)) return endOfStatement(doc, number) >= before;
    }

    return false;
}

/** The first line from there on, in that direction, that is neither blank nor only a comment. */
function significantFrom(doc: Text, number: number, step: 1 | -1): number | null {
    for (let at = number; at >= 1 && at <= doc.lines; at += step) {
        if (!SKIPPED.test(doc.line(at).text)) return at;
    }

    return null;
}

/** The line a statement ends on: where the brackets it opened are closed again. */
function endOfStatement(doc: Text, first: number): number {
    let depth = 0;

    for (let number = first; number <= Math.min(doc.lines, first + LONGEST_STATEMENT); number++) {
        const code = doc.line(number).text.replace(/"[^"]*"|'[^']*'|\/\/.*$/g, "");

        depth += (code.match(/[([{]/g)?.length ?? 0) - (code.match(/[)\]}]/g)?.length ?? 0);

        if (depth <= 0 && !code.endsWith("\\")) return number;
    }

    return first;
}

/** How many imports a statement holds: one, or each line between the brackets of Go's grouped form. */
function entriesOf(doc: Text, first: number, last: number): number {
    if (!/^\s*import\s*\(\s*$/.test(doc.line(first).text)) return 1;

    let count = 0;

    for (let number = first + 1; number < last; number++) {
        if (!SKIPPED.test(doc.line(number).text)) count++;
    }

    return count;
}
