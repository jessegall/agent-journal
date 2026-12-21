import type { VisitOptions } from "@inertiajs/core";
import { reactive } from "vue";
import type { PageActionData } from "@/generated/types/core";

/** The address of each action that was chosen and that the server has not answered yet. */
const asked = reactive(new Map<string, string>());

/**
 * Remembers that the action was chosen until the server answered and the page shows what came of it, or the server
 * refused it. A part of the page that knows what an action does shows that meanwhile.
 */
export function rememberAsked(action: PageActionData): Pick<VisitOptions, "onFinish"> {
    const key = keyOf(action);

    asked.set(key, pathOf(action.href ?? ""));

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

/** Whether the record is being deleted, as the address of a delete names what goes: by its command, or as its last word. */
export function isBeingDeleted(id: string): boolean {
    return [...asked.values()].some((path) => path.endsWith(`/${id}/delete`) || isDeleteCommand(path, id));
}

function isDeleteCommand(path: string, id: string): boolean {
    return path.includes("/actions/Delete") && path.endsWith(`/${id}`);
}

function keyOf(action: PageActionData): string {
    return `${action.method} ${action.href}`;
}

function pathOf(href: string): string {
    return new URL(href, window.location.origin).pathname;
}
