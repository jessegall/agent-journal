/**
 * Prints, as JSON by file, every partial selection the frontend makes and the pages that mount it. Files named on the
 * command line, or a JSON list on standard input with --stdin, narrow the output to those files and join the scan when
 * they sit outside the frontend roots, as fixtures do.
 *
 *   node --experimental-strip-types tools/refactoring/page-selections.ts domain/Tasks/resources/js/pages/tasks/TaskProofsTab.vue
 */
import { existsSync, readdirSync, readFileSync } from "node:fs";
import { join, relative } from "node:path";
import { sourceFiles } from "./frontendSources.ts";
import { aliasesOf, selectionsOf } from "./pageSelections.ts";

const CORE_ROOT = "resources/js";
const DOMAIN_FOLDER = "domain";
const ALIASES_FILE = "tsconfig.domains.json";

const named: string[] = (
    process.argv[2] === "--stdin"
        ? JSON.parse((await Array.fromAsync(process.stdin.setEncoding("utf8"))).join(""))
        : process.argv.slice(2)
).map((path: string) => relative(process.cwd(), path));
const roots = [
    CORE_ROOT,
    ...readdirSync(DOMAIN_FOLDER)
        .map((domain) => join(DOMAIN_FOLDER, domain, "resources/js"))
        .filter((root) => existsSync(root)),
];
const paths = new Set([...roots.flatMap(sourceFiles), ...named.flatMap(sourceFiles)]);
const sources = Object.fromEntries([...paths].map((path) => [path, readFileSync(path, "utf8")]));
const selections = selectionsOf(sources, aliasesOf(JSON.parse(readFileSync(ALIASES_FILE, "utf8"))));
const shown = named.length > 0
    ? named.flatMap(sourceFiles)
    : Object.keys(selections).filter((path) => selections[path].selections.length > 0);

process.stdout.write(JSON.stringify(Object.fromEntries(shown.map((path) => [path, selections[path]])), null, 2));
