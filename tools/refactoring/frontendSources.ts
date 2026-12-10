import { lstatSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import { createInterface } from 'node:readline';
import ts from 'typescript';

const SCRIPT_BLOCK = /<script\b[^>]*>([\s\S]*?)<\/script>/g;
const SKIPPED_FOLDERS = new Set(['node_modules', 'vendor', 'generated', 'actions', 'routes', 'wayfinder', 'testdata']);

/** The .ts and .vue sources under a folder, without tests, declarations and generated code; a file stands alone. */
export function sourceFiles(folder: string): string[] {
    if (!lstatSync(folder).isDirectory()) {
        return /\.(ts|vue)$/.test(folder) && !/\.(test|d)\.ts$/.test(folder) ? [folder] : [];
    }

    return readdirSync(folder).flatMap((entry) => {
        const path = join(folder, entry);

        if (lstatSync(path).isDirectory()) {
            return SKIPPED_FOLDERS.has(entry) ? [] : sourceFiles(path);
        }

        return /\.(ts|vue)$/.test(entry) && !/\.(test|d)\.ts$/.test(entry) ? [path] : [];
    });
}

export function scriptsOf(path: string, source: string): { script: ts.SourceFile; offset: number }[] {
    if (!path.endsWith('.vue')) {
        return [{ script: ts.createSourceFile(path, source, ts.ScriptTarget.Latest, true), offset: 0 }];
    }

    return Array.from(source.matchAll(SCRIPT_BLOCK), (block) => ({
        script: ts.createSourceFile(path + '.ts', block[1], ts.ScriptTarget.Latest, true),
        offset: source.slice(0, block.index).split('\n').length - 1,
    }));
}

export async function readFrontendSources(read: (path: string, source: string) => unknown): Promise<void> {
    for await (const request of createInterface({ input: process.stdin, crlfDelay: Infinity })) {
        const [path, source] = JSON.parse(request) as [string, string];
        console.log(JSON.stringify(read(path, source)));
    }
}
