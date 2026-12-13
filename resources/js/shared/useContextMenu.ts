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
import type { MenuData, MenuItemData, MenuReplyData, ShellData } from "@/generated/types/core";
import {
    executorsFor,
    MenuBinding,
    type Execution,
    type MenuBindingInput,
    type MenuPageActions,
} from "@shared/menuActions";
import { showToast } from "@shared/toasts";

export type ContextMenuStatus = "loading" | "ready" | "unavailable" | "failed";

/** The element a menu opens on, its mark, and the element focus goes back to when it closes. */
export type MenuTarget = { mark: string; element: HTMLElement; opener: HTMLElement };

/** Where on the screen a menu opens. */
export type MenuPoint = { left: number; top: number };

/** The menu open now: its target and where it opens, and what the target's component binds. */
type OpenMenu = { opening: string; target: MenuTarget; point: MenuPoint; binding: MenuBinding };

const INSTANCE = "instance/";
const MARKED = "[data-context-menu]";
const EDITABLE = 'input, textarea, select, [contenteditable="true"], [contenteditable=""], [data-native-menu]';
const MEDIA = "img, video, audio, picture, canvas, svg image";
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

/** Whether the element shows text of its own that can be selected, outside a button. */
function isSelectableText(element: Element): boolean {
    const hasText = Array.from(element.childNodes).some(
        (node) => node.nodeType === Node.TEXT_NODE && node.textContent?.trim(),
    );
    const isSelectable = getComputedStyle(element).userSelect !== "none";

    return hasText && isSelectable && element.closest('button, [role="button"]') === null;
}

/** Whether a selection of text holds the element. */
function isInSelection(element: Element): boolean {
    const selection = window.getSelection();

    return selection !== null && !selection.isCollapsed && selection.containsNode(element, true);
}

/** Whether the browser keeps its own menu where the pointer is: editable fields, media, text and selections. */
export function keepsBrowserMenu(element: Element): boolean {
    return (
        element.closest(EDITABLE) !== null ||
        element.closest(MEDIA) !== null ||
        isSelectableText(element) ||
        isInSelection(element)
    );
}

/** The nearest marked element from the start up; none past an unmarked control, such as a link in a text. */
export function markedElementOf(start: Element): HTMLElement | null {
    for (let element: Element | null = start; element !== null; element = element.parentElement) {
        if (element.matches(MARKED)) return element as HTMLElement;
        if (element.matches(INTERACTIVE)) return null;
    }

    return null;
}

/** The target a right click opens: none with Shift held or where the browser keeps its menu. */
export function pointerTargetOf(event: MouseEvent): MenuTarget | null {
    const start = event.target instanceof Element ? event.target : null;

    if (start === null || event.shiftKey || keepsBrowserMenu(start)) return null;

    const element = markedElementOf(start);
    const mark = element?.dataset.contextMenu;

    return element && mark ? { mark, element, opener: element } : null;
}

/** The target the Menu key or Shift+F10 opens: the focused element's nearest mark. */
export function focusedTargetOf(focused: Element | null): MenuTarget | null {
    const element =
        focused === null || focused.closest(EDITABLE) !== null ? null : focused.closest<HTMLElement>(MARKED);
    const mark = element?.dataset.contextMenu;

    return element && mark ? { mark, element, opener: focused as HTMLElement } : null;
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

    /** What the mark binds: the binding of its component, or the key and subject the mark names itself. */
    function bindingOf(mark: string): MenuBinding {
        const bound = bindings.get(mark)?.value;

        return new MenuBinding(bound ?? splitMark(mark));
    }

    /** Opens the target's menu at the point: a menu the page holds already shows at once, any other is read. */
    function open(target: MenuTarget, point: MenuPoint, ready: MenuData | null = null): void {
        const binding = bindingOf(target.mark);
        const held = ready ?? binding.menu;

        opened.value = { opening: `o-${Date.now()}-${++openings}`, target, point, binding };

        if (held === null) return read();

        menu.value = held;
        status.value = "ready";
    }

    function read(): void {
        const current = opened.value;

        if (current === null) return;

        status.value = "loading";
        menu.value = null;

        const menuTarget = `${current.binding.key}/${encodeURIComponent(current.binding.subject)}`;

        router.reload({
            only: ["menuReply"],
            data: { menuTarget, menuOpening: current.opening },
            preserveUrl: true,
            preserveErrors: true,
            onFinish: () => takeReply(current),
        });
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

    /** Shows that a chosen action could not run. */
    function showActionError(): void {
        const text = page.props.shell?.menu.failed;

        if (text !== undefined) showToast(text);
    }

    return { opened, status, menu, chosenTarget, attach, detach, invalidate, open, read, close, choose };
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
