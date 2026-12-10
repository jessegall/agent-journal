/**
 * Lists every name the frontend declares at the top level of its .ts and .vue files, as "type<TAB>name<TAB>file:line",
 * which name-faults.php judges with every other name of the project.
 *
 *   node --experimental-strip-types tools/refactoring/list-frontend-names.ts resources/js domain
 */
import { readFileSync } from 'node:fs';
import { readFrontendSources, sourceFiles } from './frontendSources.ts';
import { frontendNamesOf, nameLine, type DeclaredName } from './frontendNames.ts';

type Placed = DeclaredName & { file: string };

if (process.argv[2] === '--stdin') {
    await readFrontendSources((file, code) => frontendNamesOf(file, code).map((declared) =>
        [declared.type, declared.name, `${file}:${declared.line}`],
    ));
} else {
    process.argv
        .slice(2)
        .flatMap(namesUnder)
        .forEach((declared) => console.log(`${nameLine(declared)}\t${declared.file}:${declared.line}`));
}

function namesUnder(folder: string): Placed[] {
    return sourceFiles(folder).flatMap((file) =>
        frontendNamesOf(file, readFileSync(file, 'utf8')).map((declared) => ({ ...declared, file })),
    );
}

