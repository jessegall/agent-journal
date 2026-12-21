import { router } from "@inertiajs/vue3";
import { inject, provide, shallowRef, type InjectionKey } from "vue";
import type { CreationFormData, PageActionData } from "@/generated/types/core";
import type { MenuPageActions } from "@shared/menuActions";
import { rememberAsked } from "@shared/askedActions";
import { useDialog } from "@shared/useDialog";

/** A part of the page that holds forms. */
export type ActionScope = {
    formOf: (action: PageActionData) => CreationFormData | null;
};

/** An action chosen in a scope, with the form it opens captured when it was chosen; none for an action without one. */
export type ChosenAction = {
    action: PageActionData;
    form: CreationFormData | null;
    scope: ActionScope;
};

/** An action was drawn where no PageActionHost stands around it. */
export class PageActionHostMissing extends Error {
    constructor() {
        super("An action of a page needs a PageActionHost around it.");
    }
}

/** An action named a form that no part around it holds. */
export class FormMissing extends Error {
    constructor(action: PageActionData) {
        super(`No part of the page holds the form of ${action.label}.`);
    }
}

/** The form among the given ones that the action opens; none when none of them is its dialog. */
function formAmong(forms: Iterable<CreationFormData>, action: PageActionData): CreationFormData | null {
    return [...forms].find((form) => form.dialog.key === action.dialog?.key) ?? null;
}

const NO_SCOPE: ActionScope = {
    formOf: () => null,
};

/**
 * Runs the actions of every page in the shell: it asks to confirm an action that needs it, then opens the form the
 * action was chosen with, opens its dialog, or visits its address.
 */
export function usePageActions() {
    /** The action whose confirmation is open; none while none is open. */
    const pending = shallowRef<ChosenAction | null>(null);

    /** The form open in the host, with the action that opened it; none while none is open. */
    const opened = shallowRef<ChosenAction | null>(null);

    const dialog = useDialog();

    function run(chosen: ChosenAction): void {
        if (chosen.form !== null) {
            opened.value = chosen;

            return;
        }

        if (chosen.action.dialog !== null) return openDialogOf(chosen.action);
        if (chosen.action.href === null) return;

        const keepsPage = chosen.action.method !== "get";

        router.visit(chosen.action.href, {
            method: chosen.action.method,
            only: chosen.action.only,
            preserveScroll: keepsPage,
            preserveState: keepsPage,
            ...(keepsPage ? rememberAsked(chosen.action) : {}),
        });
    }

    /** Runs the action with the form the scope has for it, or asks to confirm it first. */
    function chooseWithForms(action: PageActionData, scope: ActionScope): void {
        const chosen = { action, form: scope.formOf(action), scope };

        if (action.confirm === null) run(chosen);
        else pending.value = chosen;
    }

    function confirm(): void {
        const chosen = pending.value;
        pending.value = null;

        if (chosen !== null) run(chosen);
    }

    function cancel(): void {
        pending.value = null;
    }

    function closeForm(): void {
        opened.value = null;
    }

    function openDialogOf(action: PageActionData): void {
        if (!action.dialog?.component) throw new FormMissing(action);

        dialog.open(action.dialog, { title: action.label });
    }

    return { pending, opened, chooseWithForms, confirm, cancel, closeForm };
}

export type PageActions = ReturnType<typeof usePageActions>;

const pageActionsKey: InjectionKey<PageActions> = Symbol("pageActions");
const actionScopeKey: InjectionKey<ActionScope> = Symbol("actionScope");

/** Offers the actions to every page below. */
export function providePageActions(): PageActions {
    const actions = usePageActions();
    provide(pageActionsKey, actions);

    return actions;
}

/** Makes the part below a scope of its own, whose forms come before those of the scope around it. */
export function provideActionScope(forms: () => CreationFormData[]): void {
    const outer = inject(actionScopeKey, NO_SCOPE);

    provide(actionScopeKey, { formOf: (action) => formAmong(forms(), action) ?? outer.formOf(action) });
}

/** The address of an action that is a plain link; none for one that posts, asks or opens a dialog. */
export function linkOf(action: PageActionData): string | undefined {
    const isLink = action.method === "get" && action.confirm === null && action.dialog === null;

    return isLink ? (action.href ?? undefined) : undefined;
}

/** The actions of the page this part stands on, chosen in the scope around it. */
export function useHostedActions(): { linkOf: typeof linkOf; choose: (action: PageActionData) => void } {
    const actions = inject(pageActionsKey, null);
    const scope = inject(actionScopeKey, NO_SCOPE);

    if (actions === null) throw new PageActionHostMissing();

    return { linkOf, choose: (action) => actions.chooseWithForms(action, scope) };
}

/** The actions of the page, chosen with the forms a menu sent. */
export function useHostedPageActions(): MenuPageActions {
    const actions = inject(pageActionsKey, null);

    if (actions === null) throw new PageActionHostMissing();

    return {
        choose: (action, forms) => actions.chooseWithForms(action, { formOf: (wanted) => formAmong(forms, wanted) }),
    };
}
