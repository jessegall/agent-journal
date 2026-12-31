import { ref, watch, type Ref } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { PRIVATE } from "@shared/privateStorage";

const MOST_RECENT = 10;

/** The files visited last in a project or copy, the latest first. */
export function useRecentFiles(filesKey: string | null, current: Ref<string | null>): Ref<string[]> {
    const storageKey = `${PRIVATE}code-recent:${filesKey}`;
    const kept = readStoredJson("local", storageKey, (decoded) =>
        Array.isArray(decoded) ? (decoded as string[]) : null,
    );
    const recent = ref<string[]>(kept ?? []);

    watch(
        current,
        (path) => {
            if (path === null) return;

            recent.value = [path, ...recent.value.filter((other) => other !== path)].slice(0, MOST_RECENT);
            keepStoredJson("local", storageKey, recent.value);
        },
        { immediate: true },
    );

    return recent;
}
