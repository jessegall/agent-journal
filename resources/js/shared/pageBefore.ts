import { keepStoredJson, readStoredJson } from "@shared/browserStorage";

const STORAGE_KEY = "page-before";

/** A page the reader can go back to: its name and its address. */
export type PageBefore = { label: string; href: string };

/** Keeps for this browser tab the page a reading page was opened from, so its one way back leads there. */
export function keepPageBefore(page: PageBefore): void {
    keepStoredJson("session", STORAGE_KEY, page);
}

/** The page the reader came from; none for a reading page that was opened by its address. */
export function pageBefore(): PageBefore | null {
    return readStoredJson("session", STORAGE_KEY, (decoded) => decoded as PageBefore | null);
}
