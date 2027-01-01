import type { IconName } from "@components/icon/Icon.vue";
import type { CodeAnswerData } from "@generated/types/code";
import type { ProjectReadRefusal } from "@generated/types/projects";
import { withMarkedTurns } from "@shared/turningSigns";

/** One line of the tree: a folder, a file, or what an open folder says in place of its content. */
export type TreeLine = {
    key: string;
    path: string;
    depth: number;
} & (
    | { type: "folder"; name: string; isOpen: boolean }
    | { type: "file"; name: string; isPrivate: boolean }
    | { type: "loading" }
    | { type: "empty" }
    | { type: "cut"; count: number }
    | { type: "refused"; refusal: ProjectReadRefusal }
);

type FolderReader = (path: string) => CodeAnswerData | undefined;

/** The path of something in a folder; the project itself has an empty one. */
export function pathIn(folder: string, name: string): string {
    return folder === "" ? name : `${folder}/${name}`;
}

/** The folder a path stands in. */
export function folderOf(path: string): string {
    return path.slice(0, Math.max(0, path.lastIndexOf("/")));
}

/** The last step of a path. */
export function nameOf(path: string): string {
    return path.slice(path.lastIndexOf("/") + 1);
}

/** The folders a path stands in, the project itself first. */
export function foldersAbove(path: string): string[] {
    const steps = path.split("/").slice(0, -1);

    return ["", ...steps.map((_, index) => steps.slice(0, index + 1).join("/"))];
}

/** The lines of the folder and of every open folder in it, in the order they show. */
export function treeLines(
    folder: string,
    isOpen: (path: string) => boolean,
    read: FolderReader,
    depth = 0,
): TreeLine[] {
    const answer = read(folder);
    const note = { path: folder, depth };

    if (answer === undefined || answer.refusal === "preparing") {
        return [{ ...note, key: `${folder}/:loading`, type: "loading" }];
    }

    if (answer.folder === null) {
        return [{ ...note, key: `${folder}/:refused`, type: "refused", refusal: answer.refusal ?? "unreadable" }];
    }

    const { entries, isCut } = answer.folder;

    if (entries.length === 0) return [{ ...note, key: `${folder}/:empty`, type: "empty" }];

    const lines = entries.flatMap(({ name, type, isPrivate }): TreeLine[] => {
        const path = pathIn(folder, name);

        if (type !== "folder" || isPrivate) return [{ key: path, path, depth, type: "file", name, isPrivate }];

        const line: TreeLine = { key: path, path, depth, type: "folder", name, isOpen: isOpen(path) };

        return isOpen(path) ? [line, ...treeLines(path, isOpen, read, depth + 1)] : [line];
    });

    return isCut ? [...lines, { ...note, key: `${folder}/:cut`, type: "cut", count: entries.length }] : lines;
}

const TEXT_FILES = /\.(md|mdx|txt|rst|log)$|^(readme|license|changelog)$/i;
const PICTURES = /\.(png|jpe?g|gif|webp|svg|ico|avif)$/i;
const TESTS = /(\.(test|spec)\.\w+|Test\.php|_test\.\w+)$/;
const COMMANDS = /\.(sh|bash|zsh|fish)$/i;

/** The icon of a file, by its name. */
export function fileIconOf(name: string): IconName {
    if (TESTS.test(name)) return "flask";
    if (PICTURES.test(name)) return "image";
    if (TEXT_FILES.test(name)) return "document";
    if (COMMANDS.test(name)) return "term";

    return name.includes(".") ? "code" : "file";
}

/** What each open file is called on its tab: its name, with the folder it stands in when another one has the same. */
export function tabLabels(paths: string[]): Map<string, string> {
    const names = paths.map(nameOf);

    return new Map(
        paths.map((path) => {
            const isShared = names.filter((name) => name === nameOf(path)).length > 1;
            const folder = nameOf(folderOf(path));

            const label = isShared && folder !== "" ? `${folder}/${nameOf(path)}` : nameOf(path);

            return [path, withMarkedTurns(label)];
        }),
    );
}
