import type { FilePreviewData, GalleryTileData } from "@/generated/types/core";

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

/** A tile of a gallery as the server sends it, its thumbnail a text file unless one is given. */
export function galleryTile(key: string, given: Partial<GalleryTileData> = {}): GalleryTileData {
    return {
        key,
        label: `${key}.txt`,
        line: "2 KB · Ada",
        href: `/files/${key}`,
        icon: "file",
        mark: null,
        markLabel: null,
        contextMenu: null,
        actions: [],
        thumbnail: filePreview({ text: "First line" }),
        ...given,
    };
}
