import type { Completion, CompletionContext, CompletionResult } from "@codemirror/autocomplete";
import type { Diagnostic } from "@codemirror/lint";
import { HighlightStyle, StreamLanguage, type StreamParser } from "@codemirror/language";
import type { Text } from "@codemirror/state";
import { tags } from "@lezer/highlight";
import type { ScriptNameData, ScriptValueData, ScriptVocabularyData } from "@generated/types/scripts";

/**
 * The editor's view of the script language, as the journal sends it: every word with its help, the comparisons, the
 * triggers and commands with their typed values, and the scopes, pages and fixed sets. No word of the language is
 * written here.
 */
export type ScriptVocabulary = ScriptVocabularyData;

export type ScriptDiagnosticRange = {
    code: string;
    message: string;
    line: number;
    column: number;
    length: number;
};

type Opening = {
    keyword: string;
    trigger: ScriptNameData | undefined;
    valuesName: string;
};

const ACTOR_NAME = "actor";

const ACTOR_VALUES = ["id", "name", "type"];

/**
 * The colours of a script: those of the chosen scheme, or else the theme's own tones.
 */
export const scriptColors = HighlightStyle.define([
    { tag: tags.keyword, color: "var(--script-keyword, var(--tone-work))" },
    { tag: tags.string, color: "var(--script-string, var(--tone-good))" },
    { tag: [tags.number, tags.atom], color: "var(--script-number, var(--tone-warn))" },
    { tag: tags.propertyName, color: "var(--script-member, var(--tone-commit))" },
    { tag: tags.operatorKeyword, color: "var(--script-condition, var(--tone-started-agent))" },
    { tag: tags.operator, color: "var(--text-2)" },
    { tag: tags.comment, color: "var(--script-comment, var(--text-4))", fontStyle: "italic" },
]);

function wordsOf(entries: { words: string }[]): Set<string> {
    return new Set(entries.flatMap((entry) => entry.words.split(" ")));
}

/**
 * Highlights the keywords and grammar words, the words of comparisons, values, strings and comments of a script.
 */
export function scriptHighlighting(vocabulary: ScriptVocabulary): StreamLanguage<unknown> {
    const comparisonWords = wordsOf(vocabulary.comparisons);
    const languageWords = [...wordsOf(vocabulary.keywords), ...vocabulary.grammarWords];
    const keywords = new Set(languageWords.filter((word) => !comparisonWords.has(word)));
    const parser: StreamParser<unknown> = {
        token(stream) {
            if (stream.eatSpace()) return null;

            if (stream.match("#")) {
                stream.skipToEnd();

                return "comment";
            }

            if (stream.match(/^"(?:[^"\\]|\\.)*"?/)) return "string";

            if (stream.match(/^-?\d+(?:\.\d+)?\b/)) return "number";

            const symbol = stream.match(/^[<>]=?/);

            if (typeof symbol === "object" && symbol !== null && comparisonWords.has(symbol[0]))
                return "operatorKeyword";

            const word = stream.match(/^[A-Za-z_][A-Za-z0-9_.-]*/);

            if (typeof word !== "object" || word === null) {
                stream.next();

                return null;
            }

            const text = word[0];

            if (comparisonWords.has(text)) return "operatorKeyword";

            if (keywords.has(text)) return "keyword";

            return text.includes(".") ? "propertyName" : "variableName";
        },
    };

    return StreamLanguage.define(parser);
}

function openingOf(source: string, vocabulary: ScriptVocabulary): Opening | undefined {
    let opening: Opening | undefined;
    let depth = 0;

    for (const line of source.split("\n")) {
        const handler = /^\s*ON\s+([\w.]+)(?:\s+AS\s+(\w+))?/.exec(line);

        if (handler) {
            const named = handler[1];
            const trigger = vocabulary.triggers.find((found) => found.name === named || found.key === named);
            opening = { keyword: "ON", trigger, valuesName: handler[2] ?? "" };
            depth = 1;
        } else if (opening && /^\s*(IF|FOR EACH)\s+/.test(line)) {
            depth++;
        } else if (opening && /^\s*END\s*$/.test(line)) {
            depth--;
            if (depth === 0) opening = undefined;
        }
    }

    return opening;
}

function valueOption(value: ScriptValueData, apply?: string): Completion {
    return { label: value.name, detail: value.type, info: value.help ?? undefined, type: "property", apply };
}

function nameOptions(names: ScriptNameData[]): Completion[] {
    return names.flatMap((named) => [
        { label: named.key, detail: named.name, type: "function" },
        { label: named.name, type: "function" },
    ]);
}

function groupsOf(vocabulary: ScriptVocabulary): string[] {
    const names = [
        ...vocabulary.triggers.map((trigger) => trigger.name),
        ...vocabulary.commands.map((command) => command.name),
        ...vocabulary.pages,
        ...vocabulary.scopes,
        ...vocabulary.enums,
    ];

    return [...new Set(names.map((name) => name.split(".").slice(0, 3).join(".")))];
}

function heldNamesOf(source: string): string[] {
    const declared = [...source.matchAll(/^\s*(?:LOCAL STORE|GLOBAL STORE|ACTOR STORE|VAR)\s+(\w+)/gm)];

    return [...new Set(declared.map((found) => found[1]))];
}

function nextComparisonWords(vocabulary: ScriptVocabulary, typed: string[]): string[] {
    const next = vocabulary.comparisons
        .map((comparison) => comparison.words.split(" "))
        .filter((words) => words.length > typed.length && typed.every((word, index) => words[index] === word))
        .map((words) => words[typed.length]);

    return [...new Set(next)];
}

function comparisonAt(vocabulary: ScriptVocabulary, before: string): CompletionResult | null {
    const trailing = /((?:[A-Z]+ )+)([A-Z]*)$/.exec(before);

    if (trailing === null) return null;

    const typed = trailing[1].trim().split(" ");

    for (let start = 0; start < typed.length; start++) {
        const words = nextComparisonWords(vocabulary, typed.slice(start));

        if (words.length > 0) {
            const help = (word: string) =>
                vocabulary.comparisons.find((comparison) =>
                    comparison.words.startsWith([...typed.slice(start), word].join(" ")),
                )?.help;

            return {
                from: before.length - trailing[2].length,
                options: words.map((word) => ({ label: word, type: "keyword", info: help(word) })),
            };
        }
    }

    return null;
}

/**
 * Offers what can stand at the cursor: a trigger after ON, a page after REDIRECT, a command after DISPATCH and its
 * values in its parentheses, a scope after SCOPE, a group after USE, the next word of a comparison, the values of the
 * block's trigger after its name and a dot, and else the words, values and stores in reach.
 */
export function scriptCompletion(vocabulary: ScriptVocabulary) {
    return (context: CompletionContext): CompletionResult | null => {
        const line = context.state.doc.lineAt(context.pos);
        const before = line.text.slice(0, context.pos - line.from);
        const source = context.state.doc.sliceString(0, context.pos);
        const word = context.matchBefore(/[A-Za-z_][\w.]*/);
        const from = word?.from ?? context.pos;
        const opening = openingOf(source, vocabulary);

        if (/^\s*ON\s+[\w.]*$/.test(before)) return { from, options: nameOptions(vocabulary.triggers) };

        if (/REDIRECT\s+[\w.]*$/.test(before)) {
            return { from, options: vocabulary.pages.map((page) => ({ label: page, type: "class" })) };
        }

        const arguments_ = /DISPATCH\s+([\w.]+)\(([^)]*)$/.exec(before);

        if (arguments_) {
            const command = vocabulary.commands.find((found) => [found.name, found.key].includes(arguments_[1]));
            const options = (command?.values ?? []).map((value) => valueOption(value, `${value.name}: `));

            return { from, options };
        }

        if (/DISPATCH\s+[\w.]*$/.test(before)) return { from, options: nameOptions(vocabulary.commands) };

        if (/SCOPE\s+[\w.]*$/.test(before)) {
            return { from, options: vocabulary.scopes.map((scope) => ({ label: scope, type: "class" })) };
        }

        if (/^\s*USE\s+[\w.]*$/.test(before)) {
            return { from, options: groupsOf(vocabulary).map((group) => ({ label: group, type: "namespace" })) };
        }

        const member = /(\w+)\.(\w*)$/.exec(before);

        if (member) {
            const memberFrom = context.pos - member[2].length;

            if (member[1] === ACTOR_NAME) {
                return { from: memberFrom, options: ACTOR_VALUES.map((name) => ({ label: name, type: "property" })) };
            }

            if (opening?.trigger && member[1] === opening.valuesName) {
                return { from: memberFrom, options: opening.trigger.values.map((value) => valueOption(value)) };
            }
        }

        const comparison = comparisonAt(vocabulary, before);

        if (comparison) return comparison;

        if (word === null && !context.explicit) return null;

        const values = opening?.trigger ? [opening.valuesName, ACTOR_NAME].filter((name) => name !== "") : [];

        return {
            from,
            options: [
                ...vocabulary.keywords.map((keyword) => ({
                    label: keyword.words,
                    info: keyword.help,
                    type: "keyword",
                })),
                ...values.map((name) => ({ label: name, apply: `${name}.`, type: "variable" })),
                ...heldNamesOf(source).map((name) => ({ label: name, type: "variable" })),
                ...vocabulary.enums.map((name) => ({ label: name, type: "constant" })),
            ],
        };
    };
}

/**
 * Turns the journal's diagnostics, which count lines and columns from 1 in code points, into editor ranges.
 */
export function editorDiagnostics(document: Text, diagnostics: ScriptDiagnosticRange[]): Diagnostic[] {
    return diagnostics
        .filter((diagnostic) => diagnostic.line >= 1 && diagnostic.line <= document.lines)
        .map((diagnostic): Diagnostic => {
            const line = document.line(diagnostic.line);
            const characters = Array.from(line.text);
            const startUnits = characters.slice(0, Math.max(diagnostic.column - 1, 0)).join("").length;
            const lengthUnits = characters
                .slice(Math.max(diagnostic.column - 1, 0), diagnostic.column - 1 + Math.max(diagnostic.length, 1))
                .join("").length;
            const from = Math.min(line.from + startUnits, line.to);

            return {
                from,
                to: Math.min(from + Math.max(lengthUnits, 1), line.to),
                severity: "error",
                message: `${diagnostic.code}: ${diagnostic.message}`,
            };
        });
}
