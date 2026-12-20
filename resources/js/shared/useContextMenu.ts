import { router, usePage } from "@inertiajs/vue3";
import {
    computed,
    inject,
    onScopeDispose,
    provide,
    ref,
    shallowRef,
    useId,
    watch,
    type ComputedRef,
    type InjectionKey,
} from "vue";
import type { MenuData, MenuGroupData, MenuItemData, MenuReplyData, ShellData } from "@/generated/types/core";
import {
    executorsFor,
    MenuBinding,
    type Execution,
    type MenuBindingInput,
    type MenuPageActions,
} from "@shared/menuActions";
import { showToast } from "@shared/toasts";

export type ContextMenuStatus = "loading" | "ready" | "unavailable" | "failed";

/**
 * The element a menu opens on, its mark, the element focus goes back to when it closes, and the text selected when it
 * opened on a selection.
 */
export type MenuTarget = { mark: string; element: HTMLElement; opener: HTMLElement; selectedText?: string };

/** Where on the screen a menu opens. */
export type MenuPoint = { left: number; top: number };

/**
 * The menu open now: its target and where it opens, what the target's component binds, and the address of the page
 * whose menu stands below it, empty for none.
 */
type OpenMenu = { opening: string; target: MenuTarget; point: MenuPoint; binding: MenuBinding; pageAddress: string };

const INSTANCE = "instance/";
const PAGE = "page";
const DELETE_GROUP = "delete";
const TEXT = "text";
const MARKED = "[data-context-menu]";
const EDITABLE = 'input, textarea, select, [contenteditable="true"], [contenteditable=""], [data-native-menu]';
const INTERACTIVE = 'button, a, input, select, textarea, [role="button"], [role="link"], [tabindex]';

/** A component asked for the menu host where no shell provides one. */
export class MenuHostMissing extends Error {
    constructor() {
        super("A menu target needs the shell's menu host around it.");
    }
}

/** The key and subject a mark names: split at its first slash, the subject decoded once. */
export function splitMark(mark: string): { key: string; subject: string } {
    const slash = mark.indexOf("/");

    if (slash === -1) return { key: mark, subject: "" };

    return { key: mark.slice(0, slash), subject: decodeURIComponent(mark.slice(slash + 1)) };
}

/** Whether a selection of text holds the element. */
function isInSelection(element: Element): boolean {
    const selection = window.getSelection();

    return selection !== null && !selection.isCollapsed && selection.containsNode(element, true);
}

/** The mark of the menu of the page at the address. */
export function pageMarkOf(address: string): string {
    return `${PAGE}/${encodeURIComponent(address)}`;
}

/** Whether a menu of the key gets the page's menu below it: every menu but the page's own and a text's. */
export function hasPageMenuBelow(key: string): boolean {
    return key !== PAGE && key !== TEXT;
}

/** The target of the open page's menu, which gives focus back to the opener when it closes. */
function pageTargetOf(opener: HTMLElement): MenuTarget {
    return { mark: pageMarkOf(window.location.pathname), element: document.body, opener };
}

/** The nearest marked element from the start up; none past an unmarked control, such as a link in a text. */
export function markedElementOf(start: Element): HTMLElement | null {
    let element: Element | null = start;

    while (element !== null && !element.matches(MARKED)) {
        if (element.matches(INTERACTIVE)) return null;

        element = element.parentElement;
    }

    return element as HTMLElement | null;
}

/**
 * The target a menu opens on from an element: a field's text menu, a selection's text menu, the nearest marked element's
 * menu, or else the open page's menu.
 */
export function menuTargetOf(start: Element): MenuTarget {
    const field = start.closest<HTMLElement>(EDITABLE);
    const opener = start instanceof HTMLElement ? start : document.body;

    if (field !== null) return { mark: `${TEXT}/field`, element: field, opener: field };

    if (isInSelection(start)) {
        const selectedText = window.getSelection()?.toString() ?? "";

        return { mark: `${TEXT}/selection`, element: opener, opener, selectedText };
    }

    const element = markedElementOf(start);
    const mark = element?.dataset.contextMenu;

    return element && mark ? { mark, element, opener: element } : pageTargetOf(opener);
}

/** The target a right click opens: the one of the element under the pointer, or the open page's. */
export function pointerTargetOf(event: MouseEvent): MenuTarget {
    const start = event.target instanceof Element ? event.target : document.body;

    return menuTargetOf(start);
}

/** The target the Menu key or Shift+F10 opens: the one of the focused element, or the open page's. */
export function focusedTargetOf(focused: Element | null): MenuTarget {
    return menuTargetOf(focused ?? document.body);
}

/** Whether a target's element no longer stands for its menu: it left the page, or its mark changed. */
export function isTargetGone(target: MenuTarget): boolean {
    if (!target.element.isConnected) return true;

    return hasPageMenuBelow(splitMark(target.mark).key) && target.element.dataset.contextMenu !== target.mark;
}

/** Whether the group is a menu's delete, which stays last. */
function isDeleteGroup(group: MenuGroupData): boolean {
    return group.key === DELETE_GROUP;
}

/** Whether the group is any other than a menu's delete. */
function isNotDeleteGroup(group: MenuGroupData): boolean {
    return group.key !== DELETE_GROUP;
}

/** Every item of the page's menu behind one item with the label, as a group of the menu it stands below. */
function pageSubmenuOf(menu: MenuData, label: string): MenuGroupData {
    const item: MenuItemData = {
        key: PAGE,
        label,
        icon: null,
        action: null,
        items: menu.groups.flatMap((group) => group.items),
        disabledReason: null,
        dangerous: false,
        shortcut: null,
        display: null,
    };

    return { key: PAGE, items: [item] };
}

/** The values of a menu's read, with the address of the page whose menu goes below it when there is one. */
function withPageAddress(values: Record<string, string>, pageAddress: string): Record<string, string> {
    return pageAddress === "" ? values : { ...values, menuPage: pageAddress };
}

/**
 * The shell's one context menu: the bindings of mounted components, the menu open now and the one read of its reply.
 * A reply to an earlier opening, or of another subject, is never taken.
 */
export function createMenuHost() {
    const page = usePage<{ shell?: ShellData; menuReply?: MenuReplyData }>();
    const bindings = new Map<string, ComputedRef<MenuBindingInput>>();
    const opened = shallowRef<OpenMenu | null>(null);
    const status = ref<ContextMenuStatus>("loading");
    const menu = shallowRef<MenuData | null>(null);
    const chosenTarget = shallowRef<MenuTarget | null>(null);
    const executors = computed(() => executorsFor(page.props.shell?.menuOwners ?? []));
    let openings = 0;

    function attach(mark: string, binding: ComputedRef<MenuBindingInput>): void {
        bindings.set(mark, binding);
    }

    function detach(mark: string): void {
        bindings.delete(mark);
    }

    /** Closes the menu when it is open on the mark. */
    function invalidate(mark: string): void {
        if (opened.value?.target.mark === mark) close();
    }

    /** What the mark binds: the binding of its component, or the key and subject the mark names itself. Also read by a part that runs its own items. */
    function bindingOf(mark: string): MenuBinding {
        const bound = bindings.get(mark)?.value;

        return new MenuBinding(bound ?? splitMark(mark));
    }

    /** Opens the target's menu at the point: a menu the page holds already shows at once, any other is read. */
    function open(target: MenuTarget, point: MenuPoint, ready: MenuData | null = null): void {
        start(target, point, ready, "");
    }

    /**
     * Opens the target's menu at the point in place of the browser's, with the open page's menu below the menu of an
     * element.
     */
    function openWithPage(target: MenuTarget, point: MenuPoint): void {
        start(target, point, null, window.location.pathname);
    }

    /** Opens the target's menu with the menu of the page at the address below it, when it gets one. */
    function start(target: MenuTarget, point: MenuPoint, ready: MenuData | null, address: string): void {
        const binding = bindingOf(target.mark);
        const held = ready ?? binding.menu;
        const pageAddress = hasPageMenuBelow(binding.key) ? address : "";
        const current = { opening: `o-${Date.now()}-${++openings}`, target, point, binding, pageAddress };

        opened.value = current;

        if (held === null) return read();

        menu.value = held;
        status.value = "ready";

        if (pageAddress !== "") readPageMenuBelow(current, held);
    }

    function read(): void {
        const current = opened.value;

        if (current === null) return;

        status.value = "loading";
        menu.value = null;

        const menuTarget = `${current.binding.key}/${encodeURIComponent(current.binding.subject)}`;
        const data = withPageAddress({ menuTarget, menuOpening: current.opening }, current.pageAddress);

        router.reload({
            only: ["menuReply"],
            data,
            preserveUrl: true,
            preserveErrors: true,
            onFinish: () => takeReply(current),
        });
    }

    /** Reads the open page's menu and puts its groups below the held menu, while the same opening is still open. */
    function readPageMenuBelow(sent: OpenMenu, held: MenuData): void {
        router.reload({
            only: ["menuReply"],
            data: { menuTarget: pageMarkOf(sent.pageAddress), menuOpening: sent.opening },
            preserveUrl: true,
            preserveErrors: true,
            onFinish: () => takePageMenu(sent, held),
        });
    }

    /** Whether the reply is the page's menu for the opening still open. */
    function isPageReplyTo(sent: OpenMenu, reply: MenuReplyData | undefined): reply is MenuReplyData {
        return opened.value === sent && reply?.opening === sent.opening && reply.key === PAGE;
    }

    /**
     * Puts the page's menu behind one item below the held menu and above its delete, which stays last, when the reply
     * answers the opening still open.
     */
    function takePageMenu(sent: OpenMenu, held: MenuData): void {
        const reply = page.props.menuReply;

        if (!isPageReplyTo(sent, reply) || !reply.menu) return;

        menu.value = {
            ...held,
            groups: [
                ...held.groups.filter(isNotDeleteGroup),
                pageSubmenuOf(reply.menu, page.props.shell?.menu.openPage ?? ""),
                ...held.groups.filter(isDeleteGroup),
            ],
            forms: [...held.forms, ...reply.menu.forms],
        };
    }

    /** Takes the page's reply when it answers the opening still open; a missing reply is a failed read. */
    function takeReply(sent: OpenMenu): void {
        const reply = page.props.menuReply;

        if (opened.value !== sent) return;

        const isReplyToOpening =
            reply?.opening === sent.opening && reply.key === sent.binding.key && reply.subject === sent.binding.subject;

        if (!isReplyToOpening) {
            status.value = "failed";

            return;
        }

        menu.value = reply.menu;
        status.value = reply.status === "ready" ? "ready" : "unavailable";
    }

    function close(): void {
        opened.value = null;
        menu.value = null;
    }

    /** Runs the item with what it was opened on, after the menu closed; a refused run shows as an error. */
    function choose(item: MenuItemData, pageActions: MenuPageActions): void {
        const current = opened.value;
        const action = item.action;

        if (current === null || action === null || item.disabledReason !== null) return;

        const context: Execution = {
            element: current.target.element,
            selectedText: current.target.selectedText ?? "",
            binding: current.binding,
            forms: menu.value?.forms ?? [],
            pageActions,
        };

        chosenTarget.value = current.target;
        close();
        void Promise.resolve()
            .then(() => executors.value.execute(action, context))
            .catch(showActionError);
    }

    /** Runs the item of a menu the page holds in a place of its own, such as the account menu, for the binding. */
    function run(item: MenuItemData, element: HTMLElement, pageActions: MenuPageActions, binding: MenuBinding): void {
        const action = item.action;

        if (action === null || item.disabledReason !== null) return;

        const context: Execution = {
            element,
            selectedText: "",
            binding,
            forms: [],
            pageActions,
        };

        void Promise.resolve()
            .then(() => executors.value.execute(action, context))
            .catch(showActionError);
    }

    /** Shows that a chosen action could not run. */
    function showActionError(): void {
        const text = page.props.shell?.menu.failed;

        if (text !== undefined) showToast(text, "danger");
    }

    return {
        opened,
        status,
        menu,
        chosenTarget,
        attach,
        detach,
        invalidate,
        open,
        openWithPage,
        read,
        close,
        choose,
        run,
        bindingOf,
    };
}

export type MenuHost = ReturnType<typeof createMenuHost>;

const menuHostKey: InjectionKey<MenuHost> = Symbol("menuHost");

/** Gives the shell's one menu host to every part below. */
export function provideMenuHost(): MenuHost {
    const host = createMenuHost();
    provide(menuHostKey, host);

    return host;
}

/** The shell's menu host. */
export function useMenuHost(): MenuHost {
    const host = inject(menuHostKey, null);

    if (host === null) throw new MenuHostMissing();

    return host;
}

/**
 * Binds this mounted component to its menu under a mark of its own; a change of what it binds closes an open menu, and
 * so does its removal.
 */
export function useMenuTarget(read: () => MenuBindingInput): { mark: string; binding: ComputedRef<MenuBindingInput> } {
    const host = useMenuHost();
    const mark = `${INSTANCE}${encodeURIComponent(useId())}`;
    const binding = computed(read);

    host.attach(mark, binding);

    const stop = watch(binding, () => host.invalidate(mark), { flush: "sync" });

    onScopeDispose(() => {
        stop();
        host.detach(mark);
        host.invalidate(mark);
    });

    return { mark, binding };
}
