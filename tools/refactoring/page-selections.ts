/**
 * Prints, as JSON by file, every partial selection the frontend makes and the pages that mount it; files named on the
 * command line, or a JSON list on standard input with --stdin, narrow the output to those files.
 *
 *   node --experimental-strip-types tools/refactoring/page-selections.ts domain/Tasks/resources/js/pages/tasks/TaskProofsTab.vue
 */
import { existsSync, readdirSync, readFileSync } from "node:fs";
import { join } from "node:path";
import { sourceFiles } from "./frontendSources.ts";
import { aliasesOf, selectionsOf } from "./pageSelections.ts";

const CORE_ROOT = "resources/js";
const DOMAIN_FOLDER = "domain";
const ALIASES_FILE = "tsconfig.domains.json";

const roots = [
    CORE_ROOT,
    ...readdirSync(DOMAIN_FOLDER)
        .map((domain) => join(DOMAIN_FOLDER, domain, "resources/js"))
        .filter((root) => existsSync(root)),
];
const sources = Object.fromEntries(
    roots.flatMap(sourceFiles).map((path) => [path, readFileSync(path, "utf8")]),
);
const selections = selectionsOf(sources, aliasesOf(JSON.parse(readFileSync(ALIASES_FILE, "utf8"))));
const named: string[] =
    process.argv[2] === "--stdin"
        ? JSON.parse((await Array.fromAsync(process.stdin.setEncoding("utf8"))).join(""))
        : process.argv.slice(2);
const shown = named.length > 0
    ? named
    : Object.keys(selections).filter((path) => selections[path].selections.length > 0);

process.stdout.write(JSON.stringify(Object.fromEntries(shown.map((path) => [path, selections[path] ?? null])), null, 2));
