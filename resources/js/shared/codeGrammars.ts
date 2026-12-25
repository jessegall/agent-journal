import type { Parser } from "@lezer/common";
import { StreamLanguage } from "@codemirror/language";
import { javascript } from "@codemirror/lang-javascript";
import { json } from "@codemirror/lang-json";
import { php } from "@codemirror/lang-php";
import { sql } from "@codemirror/lang-sql";
import { vue } from "@codemirror/lang-vue";
import { yaml } from "@codemirror/lang-yaml";
import { diff } from "@codemirror/legacy-modes/mode/diff";
import { shellCommands } from "@shared/shellCommands";

/**
 * The grammar of each language a code block can name, by every name it goes by. Loaded only once a text holds code.
 */
const typescript = javascript({ typescript: true }).language.parser;
const shellParser = StreamLanguage.define(shellCommands).parser;
const diffParser = StreamLanguage.define(diff).parser;
const yamlParser = yaml().language.parser;

export const codeGrammars: Readonly<Record<string, Parser>> = {
    php: php({ plain: true }).language.parser,
    ts: typescript,
    typescript,
    js: javascript().language.parser,
    javascript: javascript().language.parser,
    vue: vue().language.parser,
    sh: shellParser,
    bash: shellParser,
    shell: shellParser,
    zsh: shellParser,
    console: shellParser,
    sql: sql().language.parser,
    json: json().language.parser,
    yaml: yamlParser,
    yml: yamlParser,
    diff: diffParser,
    patch: diffParser,
};
