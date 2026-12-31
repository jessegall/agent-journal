import { toRaw, watch, type Ref } from "vue";

/** The copy of each chosen file whose bytes the page holds itself; a copy stands for itself. */
const copies = new WeakMap<File, File>();
const readings = new WeakMap<File, Promise<void>>();

/** The file with bytes the page holds, or as it was chosen while those are not read. */
export function ownFile(file: File): File {
    // A watched list may hand out a stand-in of Vue for a file, which is not the file the copy was made of.
    const chosen = toRaw(file);

    return copies.get(chosen) ?? chosen;
}

/**
 * Swaps each file put in the list for a copy that holds its bytes, so it still sends after the file on disk is changed,
 * moved or deleted, which a browser refuses or sends empty.
 */
export function useOwnFiles(files: Ref<File[]>): void {
    watch(
        files,
        async (given) => {
            await Promise.all(given.map((file) => readOnce(toRaw(file))));

            if (files.value.some((file) => ownFile(file) !== toRaw(file))) files.value = files.value.map(ownFile);
        },
        { immediate: true, flush: "sync" },
    );
}

function readOnce(file: File): Promise<void> {
    const reading = readings.get(file) ?? read(file);

    readings.set(file, reading);

    return reading;
}

async function read(file: File): Promise<void> {
    if (copies.has(file)) return;

    try {
        const copy = new File([await file.arrayBuffer()], file.name, {
            type: file.type,
            lastModified: file.lastModified,
        });

        copies.set(file, copy);
        copies.set(copy, copy);
    } catch (error) {
        console.warn("A chosen file could not be read, so it is sent from where it stands.", error);
    }
}
