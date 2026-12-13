/**
 * One line of a tree of folders: a folder, or what stands in an open one while it loads or when it is empty.
 */
export type FolderTreeEntry = { kind: "folder" | "loading" | "empty"; path: string; depth: number; isOpen: boolean };

/**
 * The last part of a path.
 */
export function folderNameOf(path: string): string {
    return (
        path
            .split("/")
            .filter((segment) => segment !== "")
            .pop() ?? path
    );
}
