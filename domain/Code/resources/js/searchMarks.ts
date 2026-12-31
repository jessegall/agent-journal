import type { NamePart } from "@shared/spotlightMatches";
import { folderOf, nameOf } from "./fileTree";

/** A file a search found, with the places of the typed letters in its path. */
export type FoundFile = { path: string; marks: number[] };

/** The text in pieces, with the marked letters apart; the marks count from where the text starts in the path. */
export function partsOf(text: string, marks: number[], from = 0): NamePart[] {
    const found = new Set(marks.map((mark) => mark - from));
    const parts: NamePart[] = [];

    for (let at = 0; at < text.length; at++) {
        const isFound = found.has(at);
        const last = parts.at(-1);

        if (last?.isFound === isFound) last.text += text[at];
        else parts.push({ text: text[at], isFound });
    }

    return parts;
}

/** The line in pieces, from the first and the last place of each match. */
export function partsBetween(text: string, places: number[]): NamePart[] {
    const marks = places.flatMap((start, at) =>
        at % 2 === 0 ? Array.from({ length: places[at + 1] - start }, (_, step) => start + step) : [],
    );

    return partsOf(text, marks);
}

/** The name and the folder of a found file, each in pieces. */
export function fileParts({ path, marks }: FoundFile): { name: NamePart[]; folder: NamePart[] } {
    const folder = folderOf(path);
    const name = nameOf(path);

    return { name: partsOf(name, marks, path.length - name.length), folder: partsOf(folder, marks) };
}

/** The files among these whose paths hold the typed letters in order, those whose name does first. */
export function filesAmong(paths: string[], typed: string): FoundFile[] {
    const letters = [...typed.toLowerCase().replaceAll(" ", "")];

    if (letters.length === 0) return [];

    const found = paths.flatMap((path) => {
        const inName = marksOf(path, letters, path.length - nameOf(path).length);
        const marks = inName ?? marksOf(path, letters, 0);

        return marks === null ? [] : [{ path, marks, isName: inName !== null }];
    });

    return found
        .sort((first, second) => Number(second.isName) - Number(first.isName) || first.path.length - second.path.length)
        .map(({ path, marks }) => ({ path, marks }));
}

function marksOf(path: string, letters: string[], from: number): number[] | null {
    const lower = path.toLowerCase();
    const marks: number[] = [];

    for (const letter of letters) {
        const at = lower.indexOf(letter, marks.length === 0 ? from : marks[marks.length - 1] + 1);

        if (at < 0) return null;

        marks.push(at);
    }

    return marks;
}

/** What was typed, apart from the line it ends on, such as `Invoice.php:42`. */
export function typedAndLine(typed: string): { query: string; line: number | null } {
    if (typed.trim() === ":") return { query: "", line: null };

    const found = /^(.*?):(\d+)(?::\d+)?$/.exec(typed.trim());

    if (found === null || Number(found[2]) === 0) return { query: typed.trim(), line: null };

    return { query: found[1], line: Number(found[2]) };
}
