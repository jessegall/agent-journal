import { translate } from "@shared/translate";

/**
 * The colour schemes of code, in the script editor and in the code blocks of a text. A scheme sets the theme's own variables on the editor, so everything in it
 * follows, and those of the script's words; the journal's own scheme sets none and follows light and dark. The colours
 * of the others are those of the PhpStorm scheme with the same name.
 */
export type ColorScheme = { key: string; label: string; variables: Record<string, string> };

type SchemeColors = {
    background: string;
    gutter: string;
    raised: string;
    line: string;
    activeLine: string;
    selection: string;
    text: string;
    quietText: string;
    lineNumber: string;
    keyword: string;
    condition: string;
    string: string;
    number: string;
    member: string;
    comment: string;
};

function variablesOf(colors: SchemeColors): Record<string, string> {
    return {
        "--bg": colors.background,
        "--bg-2": colors.gutter,
        "--border-2": colors.line,
        "--line": colors.line,
        "--sel": colors.selection,
        "--text": colors.text,
        "--text-2": colors.text,
        "--text-3": colors.quietText,
        "--script-raised": colors.raised,
        "--script-active-line": colors.activeLine,
        "--script-line-number": colors.lineNumber,
        "--script-keyword": colors.keyword,
        "--script-condition": colors.condition,
        "--script-string": colors.string,
        "--script-number": colors.number,
        "--script-member": colors.member,
        "--script-comment": colors.comment,
    };
}

const islandsDark: SchemeColors = {
    background: "#191a1c",
    gutter: "#191a1c",
    raised: "#27282b",
    line: "#323438",
    activeLine: "rgb(255 255 255 / 0.03)",
    selection: "#214283",
    text: "#bcbec4",
    quietText: "#a1a3ab",
    lineNumber: "#4b5059",
    keyword: "#cf8e6d",
    condition: "#16baac",
    string: "#6aab73",
    number: "#2aacb8",
    member: "#c77dbb",
    comment: "#7a7e85",
};
const islandsLight: SchemeColors = {
    background: "#ffffff",
    gutter: "#ffffff",
    raised: "#ffffff",
    line: "#ebecf0",
    activeLine: "rgb(56 113 225 / 0.05)",
    selection: "#a6d2ff",
    text: "#080808",
    quietText: "#767a8a",
    lineNumber: "#aeb3c2",
    keyword: "#0033b3",
    condition: "#00627a",
    string: "#067d17",
    number: "#1750eb",
    member: "#871094",
    comment: "#8c8c8c",
};
const darcula: SchemeColors = {
    background: "#2b2b2b",
    gutter: "#313335",
    raised: "#46484a",
    line: "#555555",
    activeLine: "rgb(255 255 255 / 0.035)",
    selection: "#214283",
    text: "#a9b7c6",
    quietText: "#a4a3a3",
    lineNumber: "#606366",
    keyword: "#cc7832",
    condition: "#20999d",
    string: "#6a8759",
    number: "#6897bb",
    member: "#9876aa",
    comment: "#808080",
};

export const colorSchemes: readonly ColorScheme[] = [
    {
        key: "islands-dark",
        label: translate("core.frontend.color_schemes.islands_dark"),
        variables: variablesOf(islandsDark),
    },
    {
        key: "islands-light",
        label: translate("core.frontend.color_schemes.islands_light"),
        variables: variablesOf(islandsLight),
    },
    { key: "darcula", label: translate("core.frontend.color_schemes.darcula"), variables: variablesOf(darcula) },
    { key: "journal", label: translate("core.frontend.color_schemes.journal"), variables: {} },
];

/** The name the chosen scheme is kept under, one choice for all code. */
export const COLOR_SCHEME_CHOICE = "script-color-scheme";
