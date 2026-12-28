/**
 * The browser's local or session storage, which a private window or a blocked site may refuse. This is the one place
 * that absorbs such a refusal: a refused read answers null, a refused write keeps the value for this visit only, and
 * both say so in the console.
 */
export type StorageArea = "local" | "session";

// What the browser refused to keep, held for this visit so the choice still works.
const held = new Map<string, string>();

function heldKey(area: StorageArea, key: string): string {
    return `${area}:${key}`;
}

function storageOf(area: StorageArea): Storage {
    return area === "local" ? window.localStorage : window.sessionStorage;
}

/**
 * The text held for this visit, which is newer than anything stored, or else the stored text; null when there is none.
 */
export function readStored(area: StorageArea, key: string): string | null {
    const heldText = held.get(heldKey(area, key));

    if (heldText !== undefined) return heldText;

    try {
        return storageOf(area).getItem(key);
    } catch (error) {
        console.warn(`The browser refused to read ${key} from its ${area} storage.`, error);

        return null;
    }
}

/**
 * The JSON value stored under the key as the parser reads it, or null when nothing is stored, the browser refuses
 * the read, the stored text is not JSON, or the parser finds no value of its kind in it.
 */
export function readStoredJson<T>(area: StorageArea, key: string, parse: (decoded: unknown) => T | null): T | null {
    const stored = readStored(area, key);

    if (stored === null) {
        return null;
    }

    let decoded: unknown;

    try {
        decoded = JSON.parse(stored);
    } catch (error) {
        console.warn(`The ${area} storage holds no JSON under ${key}.`, error);

        return null;
    }

    return parse(decoded);
}

/**
 * Stores the value as JSON under the key; a refused write leaves the value in memory for this visit.
 */
export function keepStoredJson(area: StorageArea, key: string, value: unknown): void {
    keepStored(area, key, JSON.stringify(value));
}

/**
 * Stores the text under the key: true when the browser kept it. A refused write leaves the value in memory for this
 * visit.
 */
export function keepStored(area: StorageArea, key: string, value: string): boolean {
    held.delete(heldKey(area, key));

    const isKept = changeStorage(area, key, (storage) => storage.setItem(key, value));

    if (!isKept) held.set(heldKey(area, key), value);

    return isKept;
}

/**
 * Removes what is stored under the key; what was held for this visit goes too, and a refused removal is logged in the console.
 */
export function forgetStored(area: StorageArea, key: string): void {
    held.delete(heldKey(area, key));

    changeStorage(area, key, (storage) => storage.removeItem(key));
}

/** The keys that start with the text, of what is stored in the area and of what is only held for this visit. */
export function storedKeys(area: StorageArea, start: string): string[] {
    const heldStart = heldKey(area, "");
    const heldKeys = [...held.keys()]
        .filter((key) => key.startsWith(heldStart))
        .map((key) => key.slice(heldStart.length));

    return [...keysIn(area), ...heldKeys].filter((key) => key.startsWith(start));
}

/** The keys stored in the area; none when the browser refuses the read. */
function keysIn(area: StorageArea): string[] {
    try {
        return Object.keys(storageOf(area));
    } catch (error) {
        console.warn(`The browser refused to list its ${area} storage.`, error);

        return [];
    }
}

/** Changes the storage area: true when the browser allowed it. A refusal is logged in the console. */
function changeStorage(area: StorageArea, key: string, change: (storage: Storage) => void): boolean {
    try {
        change(storageOf(area));

        return true;
    } catch (error) {
        console.warn(`The browser refused to change ${key} in its ${area} storage.`, error);

        return false;
    }
}

/**
 * Whether the browser lets this page keep values in the storage area, so a caller can say when they last only as
 * long as the page stays open.
 */
export function isStorageAvailable(area: StorageArea): boolean {
    const probe = "journal.storage-probe";

    try {
        storageOf(area).setItem(probe, probe);
        storageOf(area).removeItem(probe);

        return true;
    } catch {
        return false;
    }
}
