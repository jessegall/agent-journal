import { ref, watch } from "vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { changeBetween, fieldsOf, type DraftChange, type DraftFields } from "./draftFields";
import type { useDraftChanges } from "./useDraftChanges";

/** A part of a draft that shows as one card. */
export type DraftGroup = "trigger" | "action" | "integrations" | "limit";

const GROUPS: DraftGroup[] = ["trigger", "action", "integrations", "limit"];

/**
 * The part of a draft somebody else changed last, and the way back to how it was. A part this page saves at that moment
 * counts as its own change.
 */
export function useOthersChanges(draft: () => AutomationDraftData, changes: ReturnType<typeof useDraftChanges>) {
    const changed = ref<DraftGroup | null>(null);
    let back: DraftChange = {};
    let known: DraftFields = fieldsOf(draft());

    function note(): void {
        const before = known;
        const now = fieldsOf(draft());
        const group = GROUPS.find((name) => !changes.isSaving(name) && !isSame(before[name], now[name]));

        known = now;

        if (group === undefined) return;

        changed.value = group;
        back = changeBetween({ [group]: now[group] }, { [group]: before[group] });
    }

    function undo(): void {
        changed.value = null;
        changes.change(back);
    }

    watch(() => draft().version, note);

    return { changed, undo };
}

function isSame(first: unknown, second: unknown): boolean {
    return JSON.stringify(first) === JSON.stringify(second);
}
