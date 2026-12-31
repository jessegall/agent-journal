import type { Parser } from "@lezer/common";
import { StreamLanguage, type Language } from "@codemirror/language";
import { javascript } from "@codemirror/lang-javascript";
import { json } from "@codemirror/lang-json";
import { php } from "@codemirror/lang-php";
import { sql } from "@codemirror/lang-sql";
import { vue } from "@codemirror/lang-vue";
import { yaml } from "@codemirror/lang-yaml";
import { c, cpp, csharp, java, kotlin } from "@codemirror/legacy-modes/mode/clike";
import { css, less, sCSS } from "@codemirror/legacy-modes/mode/css";
import { diff } from "@codemirror/legacy-modes/mode/diff";
import { dockerFile } from "@codemirror/legacy-modes/mode/dockerfile";
import { go } from "@codemirror/legacy-modes/mode/go";
import { properties } from "@codemirror/legacy-modes/mode/properties";
import { python } from "@codemirror/legacy-modes/mode/python";
import { ruby } from "@codemirror/legacy-modes/mode/ruby";
import { rust } from "@codemirror/legacy-modes/mode/rust";
import { swift } from "@codemirror/legacy-modes/mode/swift";
import { toml } from "@codemirror/legacy-modes/mode/toml";
import { html, xml } from "@codemirror/legacy-modes/mode/xml";
import { shellCommands } from "@shared/shellCommands";

/**
 * The grammar of each language a code block or a file can name, by every name and ending it goes by. Loaded only once
 * code is shown.
 */
const typescriptLanguage = javascript({ typescript: true }).language;
const javascriptLanguage = javascript({ jsx: true }).language;
const shellLanguage = StreamLanguage.define(shellCommands);
const diffLanguage = StreamLanguage.define(diff);
const yamlLanguage = yaml().language;
const htmlLanguage = StreamLanguage.define(html);
const xmlLanguage = StreamLanguage.define(xml);
const pythonLanguage = StreamLanguage.define(python);
const rubyLanguage = StreamLanguage.define(ruby);
const rustLanguage = StreamLanguage.define(rust);
const propertiesLanguage = StreamLanguage.define(properties);
const kotlinLanguage = StreamLanguage.define(kotlin);
const cLanguage = StreamLanguage.define(c);
const cppLanguage = StreamLanguage.define(cpp);
const csharpLanguage = StreamLanguage.define(csharp);

export const codeLanguages: Readonly<Record<string, Language>> = {
    php: php({ plain: true }).language,
    ts: typescriptLanguage,
    mts: typescriptLanguage,
    cts: typescriptLanguage,
    typescript: typescriptLanguage,
    tsx: javascript({ typescript: true, jsx: true }).language,
    js: javascriptLanguage,
    mjs: javascriptLanguage,
    cjs: javascriptLanguage,
    jsx: javascriptLanguage,
    javascript: javascriptLanguage,
    vue: vue().language,
    sh: shellLanguage,
    bash: shellLanguage,
    shell: shellLanguage,
    zsh: shellLanguage,
    console: shellLanguage,
    sql: sql().language,
    json: json().language,
    yaml: yamlLanguage,
    yml: yamlLanguage,
    diff: diffLanguage,
    patch: diffLanguage,
    html: htmlLanguage,
    htm: htmlLanguage,
    xml: xmlLanguage,
    svg: xmlLanguage,
    plist: xmlLanguage,
    css: StreamLanguage.define(css),
    scss: StreamLanguage.define(sCSS),
    less: StreamLanguage.define(less),
    py: pythonLanguage,
    python: pythonLanguage,
    rb: rubyLanguage,
    ruby: rubyLanguage,
    rs: rustLanguage,
    rust: rustLanguage,
    go: StreamLanguage.define(go),
    toml: StreamLanguage.define(toml),
    ini: propertiesLanguage,
    conf: propertiesLanguage,
    properties: propertiesLanguage,
    dockerfile: StreamLanguage.define(dockerFile),
    java: StreamLanguage.define(java),
    kt: kotlinLanguage,
    kotlin: kotlinLanguage,
    swift: StreamLanguage.define(swift),
    c: cLanguage,
    h: cLanguage,
    cpp: cppLanguage,
    hpp: cppLanguage,
    cs: csharpLanguage,
    csharp: csharpLanguage,
};

/** The parser of each of those languages, for a short piece of code. */
export const codeGrammars: Readonly<Record<string, Parser>> = Object.fromEntries(
    Object.entries(codeLanguages).map(([name, language]) => [name, language.parser]),
);
