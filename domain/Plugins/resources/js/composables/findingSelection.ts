import { computed, reactive, type ComputedRef } from "vue";
import type { FindingChoiceData, FindingFilterData } from "@generated/types/plugins";

/** A rule with how many of the picked findings it has. */
export type PickedRule = Pick<FindingChoiceData, "value" | "label" | "skill" | "count">;

/** A picked file with all its findings, or one finding with its id. */
export type Picked = { path: string; id: string | null; rules: PickedRule[] };

/** What was picked of each check under each filter, kept while the viewer goes to the code and back. */
const pickedByFilter = reactive(new Map<string, Map<string, Picked>>());

export type FindingSelection = {
    picked: ComputedRef<Picked[]>;
    count: ComputedRef<number>;
    fileCount: ComputedRef<number>;
    isPicked: (path: string, id?: string) => boolean;
    toggle: (item: Picked) => void;
    clear: () => void;
};

/**
 * The files and findings of a check that are picked under a filter, to copy their paths or to give them to an agent
 * together. Each filter has its own, so what is given is what was counted.
 */
export function useFindingSelection(runId: () => string, filter: () => FindingFilterData): FindingSelection {
    const key = computed(() => `${runId()} ${JSON.stringify(filter())}`);
    const items = computed(() => pickedByFilter.get(key.value));
    const picked = computed(() => [...(items.value?.values() ?? [])]);

    function isPicked(path: string, id?: string): boolean {
        return items.value?.has(path) === true || (id !== undefined && items.value?.has(id) === true);
    }

    function toggle(item: Picked): void {
        const kept = new Map(items.value ?? []);
        const isOn = isPicked(item.path, item.id ?? undefined);

        kept.delete(item.path);
        if (item.id !== null) kept.delete(item.id);
        if (item.id === null) dropLines(kept, item.path);
        if (!isOn) kept.set(item.id ?? item.path, item);

        pickedByFilter.set(key.value, kept);
    }

    return {
        picked,
        count: computed(() => findingCount(picked.value)),
        fileCount: computed(() => pathsOf(picked.value).length),
        isPicked,
        toggle,
        clear: () => pickedByFilter.delete(key.value),
    };
}

/** How many findings the picked items hold. */
export function findingCount(picked: readonly Picked[]): number {
    return picked.flatMap((item) => item.rules).reduce((sum, rule) => sum + rule.count, 0);
}

/** The paths of the picked items, each once. */
export function pathsOf(picked: readonly Picked[]): string[] {
    return [...new Set(picked.map((item) => item.path))];
}

/** The rules of the picked items together, the one with the most findings first. */
export function rulesOf(picked: readonly Picked[]): PickedRule[] {
    const rules = new Map<string, PickedRule>();

    for (const rule of picked.flatMap((item) => item.rules)) {
        rules.set(rule.value, { ...rule, count: rule.count + (rules.get(rule.value)?.count ?? 0) });
    }

    return [...rules.values()].sort((one, other) => other.count - one.count);
}

function dropLines(kept: Map<string, Picked>, path: string): void {
    for (const [key, item] of kept) {
        if (item.path === path) kept.delete(key);
    }
}
