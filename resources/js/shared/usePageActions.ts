import type { RequestPayload } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { inject, provide, shallowRef, type InjectionKey } from "vue";
import type { CreationFormData, PageActionData } from "@/generated/types/core";
import type { MenuPageActions } from "@shared/menuActions";
import { rememberAsked } from "@shared/askedActions";
import { isExampleOpen, isWayOut, showUnavailable } from "@shared/examplePage";
import { OWN_PAGE_HEADER } from "@shared/overlay";
import { useDialog } from "@shared/useDialog";

/** A page action with values supplied by the control that sends it. */
export type PageAction = PageActionData & { data?: Record<string, string> };

/** A part of the page that holds forms. */
export type ActionScope = {
    formOf: (action: PageActionData) => CreationFormData | null;
};

/** An action chosen in a scope, with the form it opens captured when it was chosen; none for an action without one. */
export type ChosenAction = {
    action: PageAction;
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
export function usePageActions(draftProps: () => Record<string, unknown> = () => ({})) {
    /** The action whose confirmation is open; none while none is open. */
    const pending = shallowRef<ChosenAction | null>(null);

    /** The confirmed action whose request is on its way; the confirmation stays open until it ends, none while none. */
    const sending = shallowRef<ChosenAction | null>(null);

    /** The form open in the host, with the action that opened it; none while none is open. */
    const opened = shallowRef<ChosenAction | null>(null);

    const dialog = useDialog();

    /** Runs the chosen action, and calls onDone once it has ended: at once, unless it posts or visits an address. */
    function run(chosen: ChosenAction, onDone: () => void): void {
        if (chosen.form !== null) {
            opened.value = chosen;

            return onDone();
        }

        if (chosen.action.dialog !== null) {
            openDialogOf(chosen.action);

            return onDone();
        }

        if (chosen.action.href === null) return onDone();

        const keepsPage = chosen.action.method !== "get";
        const remembered = keepsPage ? rememberAsked(chosen.action) : {};

        router.visit<RequestPayload>(chosen.action.href, {
            method: chosen.action.method,
            only: chosen.action.only,
            ...(chosen.action.data === undefined ? {} : { data: chosen.action.data }),
            ...(chosen.action.opensOwnPage ? { headers: { [OWN_PAGE_HEADER]: "1" } } : {}),
            preserveScroll: keepsPage,
            preserveState: keepsPage,
            // Another visit must not cut off one that takes something off the page, such as a second close.
            ...(chosen.action.removes?.length ? { async: true } : {}),
            onSuccess: remembered.onSuccess,
            onFinish: (visit) => {
                remembered.onFinish?.(visit);
                onDone();
            },
        });
    }

    /**
     * Runs the action with the form the scope has for it, or asks to confirm it first. Without a confirmation, onDone
     * runs once the action has ended; a confirmed action is ended by its confirmation instead. In an example it only says
     * what the action would do, for a value of a setting with the name of that setting.
     */
    function chooseWithForms(
        action: PageAction,
        scope: ActionScope,
        onDone: () => void = () => undefined,
        setting?: string,
    ): void {
        const chosen = { action, form: scope.formOf(action), scope };

        if (isExampleOpen() && !isWayOut(action)) {
            showUnavailable();

            return onDone();
        }

        if (action.confirm === null) run(chosen, onDone);
        else pending.value = chosen;
    }

    /** Sends the confirmed action; the confirmation stays open, its button spinning, until the action has ended. */
    function confirm(): void {
        const chosen = pending.value;

        if (chosen === null || sending.value !== null) return;

        sending.value = chosen;
        run(chosen, () => endSending(chosen));
    }

    function endSending(chosen: ChosenAction): void {
        if (sending.value !== chosen) return;

        sending.value = null;
        pending.value = null;
    }

    /** Closes the confirmation, unless its action is on its way: then Cancel, Escape and the cross do nothing. */
    function cancel(): void {
        if (sending.value === null) pending.value = null;
    }

    /** Closes the confirmation at once, even while its action is on its way, when the page changes. */
    function leavePage(): void {
        pending.value = null;
        sending.value = null;
    }

    function closeForm(): void {
        opened.value = null;
    }

    function openDialogOf(action: PageActionData): void {
        if (!action.dialog?.component) throw new FormMissing(action);

        const opening = { title: action.label };

        dialog.open(action.dialog, action.isDrafted ? { ...opening, props: draftProps } : opening);
    }

    return { pending, sending, opened, chooseWithForms, confirm, cancel, leavePage, closeForm };
}

export type PageActions = ReturnType<typeof usePageActions>;

const pageActionsKey: InjectionKey<PageActions> = Symbol("pageActions");
const actionScopeKey: InjectionKey<ActionScope> = Symbol("actionScope");

/** Offers the actions to every page below; draftProps is what a dialog that may be drafted is given. */
export function providePageActions(draftProps?: () => Record<string, unknown>): PageActions {
    const actions = usePageActions(draftProps);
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
export function useHostedActions(): {
    linkOf: typeof linkOf;
    choose: (action: PageAction, onDone?: () => void, setting?: string) => void;
} {
    const actions = inject(pageActionsKey, null);
    const scope = inject(actionScopeKey, NO_SCOPE);

    if (actions === null) throw new PageActionHostMissing();

    return {
        linkOf,
        choose: (action, onDone, setting) => actions.chooseWithForms(action, scope, onDone, setting),
    };
}

/** The actions of the page, chosen with the forms a menu sent. */
export function useHostedPageActions(): MenuPageActions {
    const actions = inject(pageActionsKey, null);

    if (actions === null) throw new PageActionHostMissing();

    return {
        choose: (action, forms) => actions.chooseWithForms(action, { formOf: (wanted) => formAmong(forms, wanted) }),
    };
}
