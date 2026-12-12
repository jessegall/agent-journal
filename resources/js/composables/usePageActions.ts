import { router } from "@inertiajs/vue3";
import { inject, provide, shallowRef, type InjectionKey } from "vue";
import type { PageActionData } from "@/generated/types/core";

/**
 * Runs the actions a page offers: it opens the dialog an action names or visits its address, and first asks the question
 * of an action that has one.
 */
export function usePageActions(openDialog: (action: PageActionData) => void) {
    /** The action whose question is open; none while none is open. */
    const pendingAction = shallowRef<PageActionData | null>(null);

    /** The address of an action that is a plain link; none for one that posts, asks or opens a dialog. */
    function linkOf(action: PageActionData): string | undefined {
        const isLink = action.method === "get" && action.confirm === null && action.dialog === null;

        return isLink ? (action.href ?? undefined) : undefined;
    }

    function run(action: PageActionData): void {
        if (action.dialog !== null) return openDialog(action);
        if (action.href === null) return;

        const keepsPage = action.method !== "get";

        router.visit(action.href, {
            method: action.method,
            only: action.only,
            preserveScroll: keepsPage,
            preserveState: keepsPage,
        });
    }

    /** Runs the action, or asks its question first. */
    function choose(action: PageActionData): void {
        if (action.confirm === null) run(action);
        else pendingAction.value = action;
    }

    function confirm(): void {
        const action = pendingAction.value;
        pendingAction.value = null;

        if (action !== null) run(action);
    }

    function cancel(): void {
        pendingAction.value = null;
    }

    return { pendingAction, linkOf, choose, confirm, cancel };
}

export type PageActions = ReturnType<typeof usePageActions>;

const pageActionsKey: InjectionKey<PageActions> = Symbol("pageActions");

/** Offers the actions to every part of the page below. */
export function providePageActions(openDialog: (action: PageActionData) => void): PageActions {
    const actions = usePageActions(openDialog);
    provide(pageActionsKey, actions);

    return actions;
}

/** An action was drawn where no PageActionHost stands around it. */
export class PageActionHostMissing extends Error {
    constructor() {
        super("An action of a page needs a PageActionHost around it.");
    }
}

/** The actions of the page this part stands on. */
export function useHostedActions(): PageActions {
    const actions = inject(pageActionsKey, null);

    if (actions === null) throw new PageActionHostMissing();

    return actions;
}
