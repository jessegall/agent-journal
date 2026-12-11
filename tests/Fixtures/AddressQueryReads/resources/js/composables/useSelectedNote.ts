// Reads which note is chosen from the address query, the way a page must not.
export function selectedNote(address: string): string | null {
    return new URL(address).searchParams.get("note");
}
