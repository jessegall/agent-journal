import type { FilePreviewData, FileTileData } from "@generated/types/chat";
import { listRow } from "@shared/testing/made";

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
        ...listRow({ key, label: `${key}.txt`, line: "2 KB · Ada", href: `/files/${key}` }),
        icon: "file",
        thumbnail: filePreview({ text: "First line" }),
        ...given,
    };
}
