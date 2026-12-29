import type { FilePreviewData, FileTileData } from "@generated/types/chat";

/** A file's preview as the server sends it, with only what a test cares about given. */
export function filePreview(given: Partial<FilePreviewData> = {}): FilePreviewData {
    return {
        type: "text",
        name: "notes.txt",
        extension: "TXT",
        text: null,
        html: null,
        language: null,
        contentHref: null,
        ...given,
    };
}

/** A tile of a file as the server sends it, its thumbnail a text file unless one is given. */
export function fileTile(key: string, given: Partial<FileTileData> = {}): FileTileData {
    return {
        image: null,
        key,
        label: `${key}.txt`,
        line: "2 KB · Ada",
        href: `/files/${key}`,
        icon: "file",
        iconStatus: null,
        iconStatusLabel: null,
        driverMark: null,
        detail: null,
        tag: null,
        isUnread: false,
        lineType: null,
        section: null,
        ownerGroup: null,
        sharedWith: null,
        contextMenu: null,
        actions: [],
        thumbnail: filePreview({ text: "First line" }),
        ...given,
    };
}
