import type { VisitOptions } from "@inertiajs/core";
import { reactive } from "vue";
import type { AddedItemData, PageActionData } from "@/generated/types/core";

/** Each action that was chosen and that the server has not answered yet. */
const asked = reactive(new Map<string, PageActionData>());

/** What actions that came through took off the page: it stays off, whatever older value of the page still holds it. */
const gone = reactive(new Set<string>());

/**
 * Remembers that the action was chosen until the server answered and the page shows what came of it, or the server
 * refused it. A part of the page that knows what an action does shows that meanwhile. What a successful one took off the
 * page stays off.
 */
export function rememberAsked(action: PageActionData): Pick<VisitOptions, "onSuccess" | "onFinish"> {
    const key = keyOf(action);

    asked.set(key, action);

    return {
        onSuccess: () => action.removes?.forEach((thing) => gone.add(thing)),
        onFinish: () => asked.delete(key),
    };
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

/** Whether the thing was taken off the page, or an action on its way takes it off. */
export function isRemoved(thing: string): boolean {
    return gone.has(thing) || [...asked.values()].some(({ removes }) => removes?.includes(thing));
}

/** Whether everything the action takes off the page is off it, such as the card its close button stands on. */
export function isTakenOff(action: PageActionData | null | undefined): boolean {
    return Boolean(action?.removes?.length) && (action as PageActionData).removes!.every(isRemoved);
}

/** What the actions on their way add to the list with the key, in the order they were chosen; shown until answered. */
export function askedAdditions(list: string): AddedItemData[] {
    return [...asked.values()].flatMap(({ adds }) => (adds?.list === list ? [adds] : []));
}

function keyOf(action: PageActionData): string {
    return `${action.method} ${action.href}`;
}
