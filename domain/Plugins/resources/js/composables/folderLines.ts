import { computed, ref, watch, type ComputedRef } from "vue";
import type { FolderList, PluginFolderData } from "@generated/types/plugins";
import { useProjectSave, type ProjectChange, type SaveAnswer } from "./projectSaves";

/** One line of a list of folders; a removed one stays with its Undo until the page is left. */
export type FolderLine = {
    folder: PluginFolderData;
    isRemoved: boolean;
    isFresh: boolean;
};

/** The lines of one of the two lists of folders and what changes them. */
export type FolderLines = {
    lines: ComputedRef<FolderLine[]>;
    add: (pattern: string, answer: SaveAnswer) => void;
    remove: (folder: PluginFolderData) => void;
    undo: (folder: PluginFolderData) => void;
};

/**
 * The lines of one list of folders. Each change saves the whole list. No line moves while the page is open: a removed
 * folder keeps its place, so it can be put back, and a new one stands last.
 */
export function useFolderLines(list: FolderList, folders: () => readonly PluginFolderData[]): FolderLines {
    const save = useProjectSave();
    const order = ref<string[]>([]);
    const removed = ref<PluginFolderData[]>([]);
    const fresh = ref<string | null>(null);

    const lines = computed(() => {
        const listed = folders().filter(({ pattern }) => !isRemoved(pattern));

        return [...listed.map(lineOf), ...removed.value.map(removedLineOf)].sort(
            (one, other) => placeOf(one.folder) - placeOf(other.folder),
        );
    });

    watch(folders, keepOrder, { immediate: true });

    function lineOf(folder: PluginFolderData): FolderLine {
        return { folder, isRemoved: false, isFresh: folder.pattern === fresh.value };
    }

    function removedLineOf(folder: PluginFolderData): FolderLine {
        return { folder, isRemoved: true, isFresh: false };
    }

    function placeOf(folder: PluginFolderData): number {
        const place = order.value.indexOf(folder.pattern);

        return place === -1 ? order.value.length : place;
    }

    function keepOrder(): void {
        const unknown = folders().filter(({ pattern }) => !order.value.includes(pattern));

        order.value = [...order.value, ...unknown.map(({ pattern }) => pattern)];
    }

    function isListed(pattern: string): boolean {
        return folders().some((folder) => folder.pattern === pattern);
    }

    function isRemoved(pattern: string): boolean {
        return removed.value.some((folder) => folder.pattern === pattern);
    }

    function putBack(pattern: string): void {
        removed.value = removed.value.filter((folder) => folder.pattern !== pattern);
    }

    function putLast(pattern: string): void {
        order.value = [...order.value.filter((other) => other !== pattern), pattern];
        fresh.value = pattern;
    }

    function patternsWithout(pattern: string): string[] {
        return folders()
            .map((folder) => folder.pattern)
            .filter((other) => other !== pattern);
    }

    function changeOf(patterns: string[]): ProjectChange {
        return list === "checked" ? { checked: patterns } : { leftOut: patterns };
    }

    function changeWith(pattern: string): ProjectChange {
        return changeOf([...patternsWithout(pattern), pattern]);
    }

    function add(pattern: string, answer: SaveAnswer): void {
        const take = (): void => {
            putBack(pattern);
            putLast(pattern);
            answer.take?.();
        };

        save(() => changeWith(pattern), { ...answer, isInPage: () => isListed(pattern), take });
    }

    function remove(folder: PluginFolderData): void {
        const { pattern } = folder;

        fresh.value = null;
        removed.value = [...removed.value, folder];
        save(() => changeOf(patternsWithout(pattern)), {
            isInPage: () => !isListed(pattern),
            fail: () => putBack(pattern),
        });
    }

    function undo({ pattern }: PluginFolderData): void {
        save(() => changeWith(pattern), { isInPage: () => isListed(pattern), take: () => putBack(pattern) });
    }

    return { lines, add, remove, undo };
}
