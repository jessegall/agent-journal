import { usePage } from "@inertiajs/vue3";
import { computed, onScopeDispose, watch } from "vue";
import { reloadAutomatically } from "@shared/automaticRequests";
import { dropFromTab } from "@shared/tabProps";

/** The milliseconds before what could not be read is read again: twice as long after each failure, to the longest. */
const FIRST_PAUSE = 1000;
const LONGEST_PAUSE = 5000;

/** How many reads in a row may fail before the records are left alone, until others show or the page is another. */
const MOST_FAILURES = 5;

/** A prop of the tab with a record under each key: the keys that show, the keys it holds, and of those the whole ones. */
export type TabSource = {
    name: string;
    shownKeys: () => string[];
    heldKeys: () => string[];
    wholeKeys?: () => string[];
};

/**
 * Reads the records that show and are not here yet, all in one request and each once; from then on they are live. What
 * could not be read is read again after a moment, a few times and only while somebody looks at the tab. What no longer
 * shows is forgotten, so nothing reads it again.
 */
export function useTabReads(sources: TabSource[]): void {
    const page = usePage();
    const reading = new Set<string>();
    let pause = FIRST_PAUSE;
    let failures = 0;
    let isWaitingForSight = false;
    let timer: number | undefined;

    const missing = computed(() => sources.flatMap(missingOf));
    const unused = computed(() => sources.flatMap(unusedOf));

    watch([() => missing.value.join(), () => page.url], readAnew, { immediate: true });
    watch(() => unused.value.join(), dropUnused, { immediate: true });

    document.addEventListener("visibilitychange", readOnceSeen);

    onScopeDispose(() => {
        window.clearTimeout(timer);
        document.removeEventListener("visibilitychange", readOnceSeen);
    });

    function readAnew(): void {
        failures = 0;
        readMissing();
    }

    function readMissing(): void {
        const names = missing.value.filter((name) => !reading.has(name));

        if (names.length === 0) return;

        let isRead = false;

        names.forEach((name) => reading.add(name));
        reloadAutomatically({
            only: names,
            // The first failure is shown; one that lasts is not shown again and again.
            onHttpException: pause > FIRST_PAUSE ? () => false : undefined,
            onSuccess: () => {
                isRead = true;
                failures = 0;
                pause = FIRST_PAUSE;
            },
            onFinish: () => {
                names.forEach((name) => reading.delete(name));

                if (!isRead) readLater();
            },
        });
    }

    function readLater(): void {
        window.clearTimeout(timer);
        failures += 1;

        if (failures >= MOST_FAILURES) return;

        timer = window.setTimeout(readIfSeen, pause);
        pause = Math.min(pause * 2, LONGEST_PAUSE);
    }

    function readIfSeen(): void {
        isWaitingForSight = document.hidden;

        if (!isWaitingForSight) readMissing();
    }

    function readOnceSeen(): void {
        if (isWaitingForSight) readIfSeen();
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
