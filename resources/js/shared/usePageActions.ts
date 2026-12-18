import { router, usePage } from "@inertiajs/vue3";
import { inject, nextTick, onBeforeUnmount, onMounted, provide, shallowRef, type InjectionKey } from "vue";
import type { CreationFormData, PageActionData } from "@/generated/types/core";
import type { MenuPageActions } from "@shared/menuActions";

/** A part of the page that holds forms, and opens itself a dialog that no form of it answers. */
export type ActionScope = {
    formOf: (action: PageActionData) => CreationFormData | null;
    openOther: (action: PageActionData) => void;
};

/** The dialogs the open page declares, for whatever stands outside the page, such as the shell's menu. */
export type PageDialogs = {
    declares: (action: PageActionData) => boolean;
    open: (action: PageActionData) => void;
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

/** An action named a dialog that no scope around it opens. */
export class DialogOpenerMissing extends Error {
    constructor(dialog: string | null) {
        super(`No part of the page opens the dialog ${dialog ?? "without a name"}.`);
    }
}

/** Whether an address is the open page's own, ignoring its query and fragment. */
function isAddressOfOpenPage(href: string): boolean {
    const origin = window.location.origin;

    return new URL(href, origin).pathname === new URL(usePage().url, origin).pathname;
}

/** The form among the given ones that the action opens; none when none of them is its dialog. */
function formAmong(forms: Iterable<CreationFormData>, action: PageActionData): CreationFormData | null {
    return [...forms].find((form) => form.dialog === action.dialog) ?? null;
}

const NO_SCOPE: ActionScope = {
    formOf: () => null,
    openOther: (action) => {
        throw new DialogOpenerMissing(action.dialog);
    },
};

/**
 * Runs the actions of every page in the shell: it asks to confirm an action that needs it, then opens the form the
 * action was chosen with, hands a dialog no form answers to its scope, or visits the action's address.
 */
export function usePageActions() {
    /** The action whose confirmation is open; none while none is open. */
    const pending = shallowRef<ChosenAction | null>(null);

    /** The form open in the host, with the action that opened it; none while none is open. */
    const opened = shallowRef<ChosenAction | null>(null);

    /** The dialogs of the open page; none while it offers none. */
    const pageDialogs = shallowRef<PageDialogs | null>(null);

    function run(chosen: ChosenAction): void {
        if (chosen.form !== null) {
            opened.value = chosen;

            return;
        }

        if (chosen.action.dialog !== null) return chosen.scope.openOther(chosen.action);
        if (chosen.action.href === null) return;

        const keepsPage = chosen.action.method !== "get";

        router.visit(chosen.action.href, {
            method: chosen.action.method,
            only: chosen.action.only,
            preserveScroll: keepsPage,
            preserveState: keepsPage,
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

    function openDeclared(action: PageActionData): boolean {
        if (!pageDialogs.value?.declares(action)) return false;

        pageDialogs.value.open(action);

        return true;
    }

    /** Opens a dialog on the open page when the page owns the action's record, else goes to the page the action names first. */
    function openPageDialog(action: PageActionData): void {
        if (action.href === null) {
            if (openDeclared(action)) return;

            throw new DialogOpenerMissing(action.dialog);
        }

        if (isAddressOfOpenPage(action.href) && openDeclared(action)) return;

        router.visit(action.href, { onSuccess: () => void nextTick(() => openDeclared(action)) });
    }

    return { pending, opened, pageDialogs, chooseWithForms, confirm, cancel, closeForm, openPageDialog };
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

/**
 * Makes the part below a scope of its own: its forms come before those of the scope around it, and a dialog it does
 * not open goes to the scope around it.
 */
export function provideActionScope(scope: {
    forms: () => CreationFormData[];
    openOther?: (action: PageActionData) => void;
}): void {
    const outer = inject(actionScopeKey, NO_SCOPE);

    provide(actionScopeKey, {
        formOf: (action) => formAmong(scope.forms(), action) ?? outer.formOf(action),
        openOther: scope.openOther ?? outer.openOther,
    });
}

/** Offers the dialogs a page declares to what stands outside the page, as long as the page is there. */
export function offerPageDialogs(dialogs: PageDialogs): void {
    const actions = inject(pageActionsKey, null);

    onMounted(() => {
        if (actions !== null) actions.pageDialogs.value = dialogs;
    });

    onBeforeUnmount(() => {
        if (actions?.pageDialogs.value === dialogs) actions.pageDialogs.value = null;
    });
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

/** The actions of the page, chosen with the forms a menu sent; a dialog none of them answers is one the page declares. */
export function useHostedPageActions(): MenuPageActions {
    const actions = inject(pageActionsKey, null);

    if (actions === null) throw new PageActionHostMissing();

    return {
        choose: (action, forms) =>
            actions.chooseWithForms(action, {
                formOf: (wanted) => formAmong(forms, wanted),
                openOther: actions.openPageDialog,
            }),
    };
}
