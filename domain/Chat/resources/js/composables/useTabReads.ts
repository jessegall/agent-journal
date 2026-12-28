import { usePage } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import { reloadAutomatically } from "@shared/automaticRequests";
import { dropFromTab } from "@shared/tabProps";

/** A prop of the tab with a record under each key: the keys that show, the keys it holds, and of those the whole ones. */
export type TabSource = {
    name: string;
    shownKeys: () => string[];
    heldKeys: () => string[];
    wholeKeys?: () => string[];
};

/**
 * Reads the records that show and are not here yet, all in one request and each once; from then on they are live. What no
 * longer shows is forgotten, so nothing reads it again.
 */
export function useTabReads(sources: TabSource[]): void {
    const page = usePage();
    const reading = new Set<string>();

    const missing = computed(() => sources.flatMap(missingOf));
    const unused = computed(() => sources.flatMap(unusedOf));

    watch([() => missing.value.join(), () => page.url], readMissing, { immediate: true });
    watch(() => unused.value.join(), dropUnused, { immediate: true });

    function readMissing(): void {
        const names = missing.value.filter((name) => !reading.has(name));

        if (names.length === 0) return;

        names.forEach((name) => reading.add(name));
        reloadAutomatically({ only: names, onFinish: () => names.forEach((name) => reading.delete(name)) });
    }

    function dropUnused(): void {
        dropFromTab(unused.value);
    }
}

function missingOf({ name, shownKeys, heldKeys, wholeKeys = heldKeys }: TabSource): string[] {
    const whole = wholeKeys();

    return namesIn(
        name,
        shownKeys().filter((key) => !whole.includes(key)),
    );
}

function unusedOf({ name, shownKeys, heldKeys }: TabSource): string[] {
    const shown = shownKeys();

    return namesIn(
        name,
        heldKeys().filter((key) => !shown.includes(key)),
    );
}

function namesIn(sharedName: string, keys: string[]): string[] {
    return keys.map((key) => `${sharedName}.${key}`);
}
