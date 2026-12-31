import { languageOfFile } from "@shared/codeColors";

/** What each language is called, by the endings of its files. */
const LANGUAGE_NAMES: Record<string, string> = {
    bash: "Shell",
    c: "C",
    cjs: "JavaScript",
    cs: "C#",
    cpp: "C++",
    css: "CSS",
    dockerfile: "Dockerfile",
    go: "Go",
    html: "HTML",
    ini: "INI",
    java: "Java",
    js: "JavaScript",
    json: "JSON",
    jsx: "JavaScript",
    kt: "Kotlin",
    less: "Less",
    md: "Markdown",
    mjs: "JavaScript",
    php: "PHP",
    py: "Python",
    rb: "Ruby",
    rs: "Rust",
    scss: "SCSS",
    sh: "Shell",
    sql: "SQL",
    svg: "XML",
    swift: "Swift",
    toml: "TOML",
    ts: "TypeScript",
    tsx: "TypeScript",
    vue: "Vue",
    xml: "XML",
    yaml: "YAML",
    yml: "YAML",
};

/** What the language of a file is called; none for one without a known language. */
export function languageLabelOf(fileName: string): string | null {
    return LANGUAGE_NAMES[languageOfFile(fileName)] ?? null;
}

/** What a text is indented with: tabs, a number of spaces, or nothing that can be told. */
export type Indent = { type: "tabs" } | { type: "spaces"; count: number } | null;

/** How many lines are looked at, as a long file says it in its first ones. */
const LINES_READ = 500;

/** What the text is indented with, by the least indent of its first lines. */
export function indentOf(text: string): Indent {
    const indents = text
        .split("\n", LINES_READ)
        .filter((line) => !/^\s+\*/.test(line))
        .map((line) => /^(\t| {2,})(?=\S)/.exec(line)?.[1])
        .filter((indent) => indent !== undefined);

    if (indents.length === 0) return null;
    if (indents.some((indent) => indent === "\t")) return { type: "tabs" };

    return { type: "spaces", count: Math.min(...indents.map(({ length }) => length)) };
}
