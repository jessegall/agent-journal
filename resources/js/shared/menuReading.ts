import { router, usePage } from "@inertiajs/vue3";
import { ref, shallowRef, type Ref } from "vue";
import type { MenuData, MenuGroupData, MenuItemData, MenuReplyData } from "@/generated/types/core";
import type { MenuBinding } from "@shared/menuActions";
import { PAGE, pageMarkOf, type MenuTarget } from "@shared/menuTarget";

export type ContextMenuStatus = "loading" | "ready" | "unavailable" | "failed";

/** Where on the screen a menu opens. */
export type MenuPoint = { left: number; top: number };

/**
 * The menu open now: its target and where it opens, what the target's component binds, and the address of the page
 * whose menu stands below it, empty for none.
 */
export type OpenMenu = {
    opening: string;
    target: MenuTarget;
    point: MenuPoint;
    binding: MenuBinding;
    pageAddress: string;
};

const DELETE_GROUP = "delete";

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
 * Reads the menu that is open from the server, with the menu of the page below it when it gets one. A reply to an earlier
 * opening, or of another subject, is never taken.
 */
export function createMenuReading(opened: Readonly<Ref<OpenMenu | null>>) {
    const page = usePage();
    const status = ref<ContextMenuStatus>("loading");
    const menu = shallowRef<MenuData | null>(null);

    /** Shows a menu the page holds already. */
    function hold(held: MenuData): void {
        menu.value = held;
        status.value = "ready";
    }

    /** Leaves nothing of the menu that was open. */
    function drop(): void {
        menu.value = null;
    }

    /** Reads the menu that is open, again after one that failed. */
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
                pageSubmenuOf(reply.menu, page.props.shell.menu.openPage),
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

    return { status, menu, hold, drop, read, readPageMenuBelow };
}
