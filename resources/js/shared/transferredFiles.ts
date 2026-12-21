/**
 * The files that were pasted or dropped; none when they were words. Files copied in Finder come with their names as plain
 * text, and words copied from an office program with a picture of themselves: only those words have a layout of their own.
 */
export function transferredFiles(transfer: DataTransfer | null): File[] {
    const hasWords = Boolean(transfer?.getData("text/plain") && transfer.getData("text/html"));

    return hasWords ? [] : [...(transfer?.files ?? [])];
}

/** Adds the files of a paste in place of their names; pasted words go into the field as always. */
export function takePastedFiles(event: ClipboardEvent, add: (files: File[]) => void): void {
    const files = transferredFiles(event.clipboardData);

    if (files.length === 0) return;

    event.preventDefault();
    add(files);
}
