// @vitest-environment happy-dom
import { beforeEach, expect, it, vi } from "vitest";
import { isProxy, ref } from "vue";

type Row = { key: string; value: unknown };

/** The little of IndexedDB that the storage uses, with each answer a moment later, as in a browser. */
function memoryDatabase() {
    let rows: Row[] = [];

    function answer(result: unknown) {
        const listeners: Record<string, (() => void)[]> = {};
        const request = {
            result,
            addEventListener: (name: string, listener: () => void) => (listeners[name] ??= []).push(listener),
        };

        queueMicrotask(() => ["upgradeneeded", "success", "complete"].forEach((name) => listeners[name]?.forEach(run)));

        return request;
    }

    const store = {
        put: (value: unknown, key: string) => {
            // A browser cannot store a stand-in of Vue.
            if (isProxy((value as { files: File[] }).files)) throw new DOMException("not cloned", "DataCloneError");

            rows = [...rows.filter((row) => row.key !== key), { key, value }];

            return answer(key);
        },
        get: (key: string) => answer(rows.find((row) => row.key === key)?.value),
        delete: (key: string) => answer((rows = rows.filter((row) => row.key !== key))),
        clear: () => answer((rows = [])),
        openCursor: () => {
            const walk = answer(null);

            for (const row of rows) {
                const cursor = {
                    value: row.value,
                    delete: () => (rows = rows.filter((other) => other !== row)),
                    continue: () => undefined,
                };
                const listen = walk.addEventListener;

                walk.addEventListener = (name, listener) => {
                    walk.result = cursor;
                    if (name === "success") listener();
                    walk.result = null;

                    return listen(name, listener);
                };
            }

            return walk;
        },
    };

    return {
        open: () =>
            answer({
                createObjectStore: () => store,
                transaction: () => ({ ...answer(null), objectStore: () => store }),
            }),
    };
}

function run(listener: () => void): void {
    listener();
}

const file = new File(["words"], "notes.txt");

beforeEach(() => vi.resetModules());

it("keeps the files under their key until they are forgotten", async () => {
    vi.stubGlobal("indexedDB", memoryDatabase());

    const { forgetFiles, keepFiles, readFiles } = await import("./fileStorage");

    expect(await keepFiles("chat", [file])).toBe(true);
    expect(await readFiles("chat")).toEqual([file]);
    expect(await readFiles("other")).toEqual([]);

    await forgetFiles("chat");

    expect(await readFiles("chat")).toEqual([]);
});

it("keeps the files of a list a page watches", async () => {
    vi.stubGlobal("indexedDB", memoryDatabase());

    const { keepFiles, readFiles } = await import("./fileStorage");

    expect(await keepFiles("chat", ref([file]).value)).toBe(true);
    expect(await readFiles("chat")).toEqual([file]);
});

it("forgets files that were kept before the moment", async () => {
    vi.stubGlobal("indexedDB", memoryDatabase());

    const { forgetFilesBefore, keepFiles, readFiles } = await import("./fileStorage");

    await keepFiles("chat", [file]);
    await forgetFilesBefore(Date.now() - 1000);

    expect(await readFiles("chat")).toEqual([file]);

    await forgetFilesBefore(Date.now() + 1000);

    expect(await readFiles("chat")).toEqual([]);
});

it("says so when the browser has no place for files", async () => {
    vi.stubGlobal("indexedDB", undefined);

    const { keepFiles, readFiles } = await import("./fileStorage");

    expect(await keepFiles("chat", [file])).toBe(false);
    expect(await readFiles("chat")).toEqual([]);
});
