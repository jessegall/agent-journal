import type {
    AppearanceMenuActionData,
    CodeThemeMenuActionData,
    CopyTextMenuActionData,
    CreationFormData,
    FoldGroupsMenuActionData,
    FullScreenMenuActionData,
    KeyboardHelpMenuActionData,
    MenuActionData,
    MenuData,
    MenuItemData,
    OpenAddressMenuActionData,
    OpenSearchMenuActionData,
    PageActionData,
    PageMenuActionData,
    StoredChoiceMenuActionData,
    TextEditMenuActionData,
    WordsMenuActionData,
} from "@/generated/types/core";
import { chooseAppearance, isAppearanceChosen, type Appearance } from "./useAppearance";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { editText } from "@shared/textEdits";
import { chooseStored } from "@shared/useStoredChoice";
import { isCodeThemeChosen, saveCodeTheme } from "@shared/codeTheme";
import { useCopy } from "@shared/useCopy";
import { useDialog } from "@shared/useDialog";
import { domainOwnerOf } from "@shared/domainOwner";
import { PHONE_WIDTH } from "@shared/useMediaMatch";

/** A capability a mounted component lends to its menu, such as a text field; T is what it lends. */
export type MenuCapability<T> = { readonly name: string; readonly lent?: T };

/** One capability with what the component lends for it. */
export type MenuCapabilityEntry = { capability: MenuCapability<unknown>; adapter: unknown };

/**
 * What a component binds to its menu: the menu's key and subject, what it lends, the menu when the page holds it, and the
 * version of its record, whose change closes an open menu.
 */
export type MenuBindingInput = {
    key: string;
    subject: string;
    capabilities?: readonly MenuCapabilityEntry[];
    menu?: MenuData | null;
    version?: string;
};

/** The actions of the page a menu runs a page action through. */
export type MenuPageActions = {
    choose: (action: PageActionData, forms: readonly CreationFormData[]) => void;
};

/** Everything an action of a menu runs with, taken when it is chosen. */
export type Execution = {
    element: HTMLElement;
    selectedText: string;
    binding: MenuBinding;
    forms: readonly CreationFormData[];
    pageActions: MenuPageActions;
};

/** Runs one type of menu action. */
export type Executor<A extends MenuActionData> = {
    execute: (action: A, context: Execution) => void | Promise<void>;
    /** Whether the action is the choice made now, for an action drawn as one of several choices. */
    isChosen?: (action: A) => boolean;
};

/** The table of executors one owner gives, by the type of action each runs. */
export type ExecutorTable = Record<string, Executor<never>>;

/** A capability asked of a binding that does not lend it. */
export class MenuCapabilityMissing extends Error {
    constructor(name: string) {
        super(`The menu's component lends no ${name}.`);
    }
}

/** An action ran for another subject than the one its menu is bound to. */
export class MenuSubjectChanged extends Error {
    constructor(expected: string, bound: string) {
        super(`The menu was opened for ${expected} but is bound to ${bound}.`);
    }
}

/** Two owners give an executor for one type of action. */
export class DuplicateMenuExecutor extends Error {
    constructor(type: string) {
        super(`Two executors run the menu action ${type}.`);
    }
}

/** No owner gives an executor for a type of action. */
export class MissingMenuExecutor extends Error {
    constructor(type: string) {
        super(`No executor runs the menu action ${type}.`);
    }
}

/** What a mounted component binds to its menu, read by the actions that need it. */
export class MenuBinding {
    constructor(private readonly input: MenuBindingInput) {}

    get key(): string {
        return this.input.key;
    }

    get subject(): string {
        return this.input.subject;
    }

    /** The menu the page holds for the binding; none for one read when it opens. */
    get menu(): MenuData | null {
        return this.input.menu ?? null;
    }

    /** What the component lends for the capability. */
    require<T>(capability: MenuCapability<T>): T {
        const entry = this.input.capabilities?.find((candidate) => candidate.capability === capability);

        if (entry === undefined) throw new MenuCapabilityMissing(capability.name);

        return entry.adapter as T;
    }

    /** Whether the component lends the capability. */
    lends<T>(capability: MenuCapability<T>): boolean {
        return this.input.capabilities?.some((candidate) => candidate.capability === capability) ?? false;
    }

    /** Refuses an action meant for another subject than the bound one. */
    requireSubject(id: string): void {
        if (id !== this.input.subject) throw new MenuSubjectChanged(id, this.input.subject);
    }
}

/** A capability's name made into its token. */
export function menuCapability<T>(name: string): MenuCapability<T> {
    return { name };
}

/** What a component that shows all or fewer lines lends: whether it shows all of them now, and the switch. */
export type ExpandableControls = { isExpanded: boolean; toggle: () => void };

/** The capability of a component that shows all or fewer lines. */
export const expandable = menuCapability<ExpandableControls>("expandable");

/** What a list with groups lends: opening or folding every one of them. */
export type GroupFoldControls = { setAll: (isOpen: boolean) => void };

/** The capability of a group of a list that folds with the others. */
export const foldingGroups = menuCapability<GroupFoldControls>("folding-groups");

/** Whether an item shows for the binding: one with a display condition only while the window or the bound component matches it. */
export function isItemShown(item: MenuItemData, binding: MenuBinding): boolean {
    if (!item.display) return true;
    if (item.display === "wide-window") return !window.matchMedia(PHONE_WIDTH).matches;
    if (!binding.lends(expandable)) return false;

    return binding.require(expandable).isExpanded === (item.display === "expanded");
}

/** What a component lends for a capability, as an entry of its binding. */
export function provideMenuCapability<T>(capability: MenuCapability<T>, adapter: T): MenuCapabilityEntry {
    return { capability, adapter };
}

/** The executors of every type of menu action, filled from the tables of the owners. */
export class MenuExecutorRegistry {
    private readonly executors = new Map<string, Executor<never>>();

    /** Adds the executor of a type; a second one for the same type is refused. */
    register(type: string, executor: Executor<never>): void {
        if (this.executors.has(type)) throw new DuplicateMenuExecutor(type);

        this.executors.set(type, executor);
    }

    /** Adds every executor of a table. */
    registerTable(table: ExecutorTable): void {
        for (const [type, executor] of Object.entries(table)) this.register(type, executor);
    }

    /** Runs the action with the executor of its type; a type no owner runs is refused. */
    execute(action: MenuActionData, context: Execution): void | Promise<void> {
        const executor = this.executors.get(action.type) as Executor<MenuActionData> | undefined;

        if (executor === undefined) throw new MissingMenuExecutor(action.type);

        return executor.execute(action, context);
    }
}

/** The executors core gives: a page action, also one filled with typed words, a text to copy, an edit of a text, the search, a kept choice, the colour scheme, the groups of a list, full screen and the keyboard help. */
export const coreExecutors = {
    page: {
        execute: (action: PageMenuActionData, context: Execution) =>
            context.pageActions.choose(action.page, context.forms),
    },
    words: {
        execute: (action: WordsMenuActionData, context: Execution) => openWithWords(action, context),
    },
    "copy-text": {
        execute: (action: CopyTextMenuActionData) => useCopy().copy(action.text),
    },
    "text-edit": {
        execute: (action: TextEditMenuActionData, context: Execution) =>
            editText(action.edit, context.element, context.selectedText),
    },
    "open-address": {
        execute: (action: OpenAddressMenuActionData) => {
            window.open(action.url, "_blank", "noopener");
        },
    },
    "open-search": {
        execute: (action: OpenSearchMenuActionData) => openSearch(),
    },
    "stored-choice": {
        execute: (action: StoredChoiceMenuActionData) => chooseStored(action.name, action.choice),
    },
    appearance: {
        execute: (action: AppearanceMenuActionData) => chooseAppearance(action.scheme as Appearance),
        isChosen: (action: AppearanceMenuActionData) => isAppearanceChosen(action.scheme),
    },
    "code-theme": {
        execute: (action: CodeThemeMenuActionData) => saveCodeTheme(action.theme),
        isChosen: (action: CodeThemeMenuActionData) => isCodeThemeChosen(action.theme),
    },
    "fold-groups": {
        execute: (action: FoldGroupsMenuActionData, context: Execution) => {
            const folding = context.binding.require(foldingGroups);

            folding.setAll(action.isOpen);
        },
    },
    "full-screen": {
        execute: (action: FullScreenMenuActionData) => toggleFullScreen(),
    },
    "keyboard-help": {
        execute: (action: KeyboardHelpMenuActionData) => openKeyboardHelp(),
    },
} satisfies {
    page: Executor<PageMenuActionData>;
    words: Executor<WordsMenuActionData>;
    "copy-text": Executor<CopyTextMenuActionData>;
    "text-edit": Executor<TextEditMenuActionData>;
    "open-address": Executor<OpenAddressMenuActionData>;
    "open-search": Executor<OpenSearchMenuActionData>;
    "stored-choice": Executor<StoredChoiceMenuActionData>;
    appearance: Executor<AppearanceMenuActionData>;
    "code-theme": Executor<CodeThemeMenuActionData>;
    "fold-groups": Executor<FoldGroupsMenuActionData>;
    "full-screen": Executor<FullScreenMenuActionData>;
    "keyboard-help": Executor<KeyboardHelpMenuActionData>;
};

/** Opens the form or dialog of the page action with the words in its field; without words it opens as it is. */
function openWithWords({ page, field }: WordsMenuActionData, context: Execution): void {
    const words = context.selectedText;
    const { dialog } = page;

    if (words === "" || dialog === null) return context.pageActions.choose(page, context.forms);

    if (context.forms.some((form) => form.dialog.key === dialog.key)) {
        context.pageActions.choose(page, context.forms.map((form) => filledForm(form, field, words)));
    } else {
        useDialog().open(dialog, { title: page.label, props: () => ({ filled: { [field]: words } }) });
    }
}

/** The form with the words as the value of its field. */
function filledForm(form: CreationFormData, name: string, value: string): CreationFormData {
    return { ...form, fields: form.fields.map((field) => (field.name === name ? { ...field, value } : field)) };
}

/** Turns the browser's full screen on, or off while it is on. */
function toggleFullScreen(): void {
    if (document.fullscreenElement) {
        void document.exitFullscreen();

        return;
    }

    void document.documentElement.requestFullscreen();
}

/** Opens the list of keyboard shortcuts. */
function openKeyboardHelp(): void {
    useShellOverlays().isHelpOpen.value = true;
}

/** Whether an action drawn as one of several choices is the choice made now; none for an action that is no choice. */
export function chosenStateOf(action: MenuActionData | null): boolean | null {
    if (action === null) return null;

    const executor = (coreExecutors as Record<string, Executor<never> | undefined>)[action.type];
    const isChosen = executor?.isChosen as ((given: MenuActionData) => boolean) | undefined;

    return isChosen === undefined ? null : isChosen(action);
}

/** Opens the search of every command, page and record. */
function openSearch(): void {
    useShellOverlays().isSearchOpen.value = true;
}

type ExecutorModule = { default: ExecutorTable };

// Each domain's table is its resources/js/menuActions.ts, found as pages are, so core names no domain.
const domainTables = {
    ...import.meta.glob<ExecutorModule>("../../../domain/*/resources/js/menuActions.ts", { eager: true }),
    ...import.meta.glob<ExecutorModule>("../../../domain/Core/*/resources/js/menuActions.ts", { eager: true }),
    ...import.meta.glob<ExecutorModule>("../../../vendor/*/*/resources/js/menuActions.ts", { eager: true }),
    ...import.meta.glob<ExecutorModule>("../../../vendor/*/*/domain/*/resources/js/menuActions.ts", { eager: true }),
};

/** The executors of core and of the owners that run, in the order of their folders. */
export function executorsFor(owners: readonly string[]): MenuExecutorRegistry {
    const executors = new MenuExecutorRegistry();
    const running = Object.keys(domainTables)
        .sort()
        .filter((path) => owners.includes(domainOwnerOf(path)));

    executors.registerTable(coreExecutors as unknown as ExecutorTable);

    for (const path of running) executors.registerTable(domainTables[path]!.default);

    return executors;
}

/** The page actions of a menu, group after group, as the menu lists them: the delete last. */
export function pageActionsOf(menu: MenuData | null): PageActionData[] {
    if (menu === null) return [];

    return menu.groups
        .flatMap((group) => group.items)
        .flatMap((item) => (item.action?.type === "page" ? [(item.action as PageMenuActionData).page] : []));
}
