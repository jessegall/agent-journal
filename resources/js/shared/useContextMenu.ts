import { usePage } from "@inertiajs/vue3";
import {
    computed,
    inject,
    onScopeDispose,
    provide,
    shallowRef,
    useId,
    watch,
    type ComputedRef,
    type InjectionKey,
} from "vue";
import type { MenuActionData, MenuData, MenuItemData } from "@/generated/types/core";
import {
    executorsFor,
    MenuBinding,
    type Execution,
    type MenuBindingInput,
    type MenuPageActions,
} from "@shared/menuActions";
import { createMenuReading, type MenuPoint, type OpenMenu } from "@shared/menuReading";
import { hasPageMenuBelow, splitMark, type MenuTarget } from "@shared/menuTarget";
import { showToast } from "@shared/toasts";

const INSTANCE = "instance/";

/** A component asked for the menu host where no shell provides one. */
export class MenuHostMissing extends Error {
    constructor() {
        super("A menu target needs the shell's menu host around it.");
    }
}

/**
 * The shell's one context menu: the bindings of mounted components, the menu open now, and running the item that is
 * chosen in it.
 */
export function createMenuHost() {
    const page = usePage();
    const bindings = new Map<string, ComputedRef<MenuBindingInput>>();
    const opened = shallowRef<OpenMenu | null>(null);
    const { status, menu, hold, drop, read, readPageMenuBelow } = createMenuReading(opened);
    const chosenTarget = shallowRef<MenuTarget | null>(null);
    const executors = computed(() => executorsFor(page.props.shell.menuOwners));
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

        hold(held);

        if (pageAddress !== "") readPageMenuBelow(current, held);
    }

    function close(): void {
        opened.value = null;
        drop();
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
        execute(action, context);
    }

    /**
     * Runs the item of a menu the page holds in a place of its own, such as the account menu, for the binding, with the
     * words and forms given to it.
     */
    function run(
        item: MenuItemData,
        element: HTMLElement,
        pageActions: MenuPageActions,
        binding: MenuBinding,
        given: Partial<Pick<Execution, "selectedText" | "forms">> = {},
    ): void {
        const action = item.action;

        if (action === null || item.disabledReason !== null) return;

        const context: Execution = {
            element,
            selectedText: "",
            binding,
            forms: [],
            pageActions,
            ...given,
        };

        execute(action, context);
    }

    function execute(action: MenuActionData, context: Execution): void {
        void Promise.resolve()
            .then(() => executors.value.execute(action, context))
            .catch(showActionError);
    }

    /** Shows that a chosen action could not run. */
    function showActionError(): void {
        showToast(page.props.shell.menu.failed, "danger");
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
