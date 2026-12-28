import { computed, onMounted, reactive } from "vue";
import { keepStored, readStored } from "@shared/browserStorage";

/** A group of a list that folds: its key, and whether it starts folded. */
export type FoldingGroup = { key: string; isFolded: boolean };

const OPEN = "open";
const FOLDED = "folded";

/**
 * Which groups of a list are open. A group stays folded or open as a user left it, kept in the browser under the name of
 * the list; one that starts folded is open while nothing else is there, unless the list has others beside these.
 */
export function useGroupFolds(
    name: string,
    groups: () => FoldingGroup[],
    { hasOthers = false }: { hasOthers?: boolean } = {},
): { isOpen: (group: FoldingGroup) => boolean; setOpen: (key: string, isOpen: boolean) => void } {
    const pressed = reactive(new Map<string, boolean>());
    const isAllFolded = computed(() => !hasOthers && groups().every(({ isFolded }) => isFolded));

    onMounted(readFolds);

    function isOpen(group: FoldingGroup): boolean {
        return pressed.get(group.key) ?? (!group.isFolded || isAllFolded.value);
    }

    function setOpen(key: string, isGroupOpen: boolean): void {
        pressed.set(key, isGroupOpen);
        keepStored("local", storageKeyOf(key), isGroupOpen ? OPEN : FOLDED);
    }

    function readFolds(): void {
        for (const { key } of groups()) {
            const stored = readStored("local", storageKeyOf(key));

            if (stored) pressed.set(key, stored === OPEN);
        }
    }

    function storageKeyOf(key: string): string {
        return `${name}.${key}`;
    }

    return { isOpen, setOpen };
}
