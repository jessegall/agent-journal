import type { VisitOptions } from "@inertiajs/core";
import { reactive } from "vue";
import type { AddedItemData, PageActionData } from "@/generated/types/core";

/** Each action that was chosen and that the server has not answered yet. */
const asked = reactive(new Map<string, PageActionData>());

/**
 * Remembers that the action was chosen until the server answered and the page shows what came of it, or the server
 * refused it. A part of the page that knows what an action does shows that meanwhile.
 */
export function rememberAsked(action: PageActionData): Pick<VisitOptions, "onFinish"> {
    const key = keyOf(action);

    asked.set(key, action);

    return { onFinish: () => asked.delete(key) };
}

/** Whether the action was chosen and is on its way, such as the one that closes a card. */
export function isAsked(action: PageActionData | null | undefined): boolean {
    return Boolean(action) && asked.has(keyOf(action as PageActionData));
}

/** The choice that counts: the one just chosen while it is on its way, else the one the record has. */
export function chosenAmong<Choice extends { action: PageActionData; isCurrent: boolean }>(
    choices: Choice[],
): Choice | undefined {
    return choices.find(({ action }) => isAsked(action)) ?? choices.find(({ isCurrent }) => isCurrent);
}

/** Whether an action on its way deletes any record. */
export function isDeletionAsked(): boolean {
    return [...asked.values()].some(({ removes }) => removes !== null);
}

/** Whether an action on its way deletes the record. */
export function isBeingDeleted(id: string): boolean {
    return [...asked.values()].some(({ removes }) => removes === id);
}

/** What the actions on their way add to the list with the key, in the order they were chosen; shown until answered. */
export function askedAdditions(list: string): AddedItemData[] {
    return [...asked.values()].flatMap(({ adds }) => (adds?.list === list ? [adds] : []));
}

function keyOf(action: PageActionData): string {
    return `${action.method} ${action.href}`;
}
