import { toRaw } from "vue";

/**
 * The files this browser keeps for what a user wrote and did not send, each list under a key, in its IndexedDB: they are
 * too big for the storage of texts. A browser may refuse it, as in some private windows. This is the one place that
 * absorbs such a refusal: a refused read finds no files, a refused write says so.
 */
const DATABASE = "journal.files";
const STORE = "files";

type KeptFiles = { files: File[]; keptAt: number };

let opened: Promise<IDBDatabase> | null = null;

/** Keeps the files under the key, in the place of those that stood there: true when the browser keeps them. */
export async function keepFiles(key: string, files: File[]): Promise<boolean> {
    if (files.length === 0) {
        await forgetFiles(key);

        return true;
    }

    // A list a page watches is a stand-in of Vue, which a browser cannot store.
    const kept: KeptFiles = { files: files.map((file) => toRaw(file)), keptAt: Date.now() };

    return (await run("readwrite", (store) => store.put(kept, key))) !== null;
}

/** The files kept under the key; none when there are none or the browser refuses the read. */
export async function readFiles(key: string): Promise<File[]> {
    const kept = await run<KeptFiles | undefined>("readonly", (store) => store.get(key));

    return kept?.result?.files ?? [];
}

export async function forgetFiles(key: string): Promise<void> {
    await run("readwrite", (store) => store.delete(key));
}

/** Forgets every list of files that was kept before the moment. */
export async function forgetFilesBefore(moment: number): Promise<void> {
    await run("readwrite", (store) => {
        const walk = store.openCursor();

        walk.addEventListener("success", () => {
            const cursor = walk.result;

            if (cursor === null) return;
            if ((cursor.value as KeptFiles).keptAt < moment) cursor.delete();

            cursor.continue();
        });

        return walk;
    });
}

export async function forgetAllFiles(): Promise<void> {
    await run("readwrite", (store) => store.clear());
}

/** Runs a request in the store: its result once the browser wrote it down, or null when the browser refused. */
async function run<Result>(
    mode: IDBTransactionMode,
    act: (store: IDBObjectStore) => IDBRequest<Result>,
): Promise<{ result: Result } | null> {
    if (window.indexedDB === undefined) return null;

    try {
        const transaction = (await database()).transaction(STORE, mode);
        const request = act(transaction.objectStore(STORE));

        await new Promise<void>((resolve, reject) => {
            transaction.addEventListener("complete", () => resolve());
            transaction.addEventListener("abort", () => reject(transaction.error));
        });

        return { result: request.result };
    } catch (error) {
        console.warn("The browser refused to keep or read files.", error);

        return null;
    }
}

function database(): Promise<IDBDatabase> {
    opened ??= new Promise((resolve, reject) => {
        const request = window.indexedDB.open(DATABASE, 1);

        request.addEventListener("upgradeneeded", () => request.result.createObjectStore(STORE));
        request.addEventListener("success", () => resolve(request.result));
        request.addEventListener("error", () => reject(request.error));
    });

    // One that was refused is tried again the next time.
    opened.catch(() => (opened = null));

    return opened;
}
