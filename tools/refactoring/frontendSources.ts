import { createInterface } from 'node:readline';
import ts from 'typescript';

const SCRIPT_BLOCK = /<script\b[^>]*>([\s\S]*?)<\/script>/g;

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
