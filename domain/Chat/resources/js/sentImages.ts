import { reactive } from "vue";

const pictures = new WeakMap<File, string>();
const byAttachment = reactive(new Map<string, string>());

/** Where the browser shows its own copy of the picture, the same each time; none for a file that is no picture. */
export function pictureOf(file: File): string | null {
    if (!file.type.startsWith("image/")) return null;

    const known = pictures.get(file) ?? URL.createObjectURL(file);

    pictures.set(file, known);

    return known;
}

/** Keeps showing the browser's own copies on the stored message, so its pictures do not load again under the reader. */
export function keepPictures(files: File[], attachments: { id: string; name: string }[]): void {
    if (files.length !== attachments.length) return;

    files.forEach((file, index) => {
        const picture = pictureOf(file);

        if (picture !== null && attachments[index].name === file.name) byAttachment.set(attachments[index].id, picture);
    });
}

/** The browser's own copy of the stored picture; none when this page did not send it. */
export function sentPictureOf(attachmentId: string): string | null {
    return byAttachment.get(attachmentId) ?? null;
}
