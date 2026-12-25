// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";

const page = reactive<{ props: Record<string, unknown> }>({
    props: {
        notificationBell: {
            label: "Notifications",
            unreadLabel: "unread",
            href: "/notifications",
            seeAllLabel: "See all notifications",
            emptyLabel: "No notifications yet",
        },
        navigationCurrent: [] as string[],
        unreadNotifications: 3,
        recentNotificationItems: [
            {
                key: "n1",
                label: "Task done",
                line: "Task 7 is done.",
                href: "/notifications/n1",
                icon: "activity",
                mark: "busy",
                markLabel: "Unread",
                actions: [],
            },
        ],
    },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup:
            (props, { slots, attrs }) =>
            () =>
                h("a", { ...attrs, href: props.href }, slots.default?.()),
    }),
}));

const { default: ShellSection } = await import("./ShellSection.vue");
const { shownToasts } = await import("@shared/toasts");

describe("the notifications in the sidebar", () => {
    it("counts each alert on the health of the journal too", async () => {
        const unread = page.props.unreadNotifications;

        page.props.health = {
            alerts: [{ measure: "memory" }, { measure: "queue" }],
            near: [],
            solved: null,
            href: "/",
        };

        const view = mount(ShellSection);
        const bell = view.get("[data-notification-bell]");

        expect(bell.text()).toContain("5");
        expect(bell.attributes("aria-label")).toBe("Notifications, 3 unread, 2 over limit");

        page.props.unreadNotifications = 0;
        page.props.health = null;
        await nextTick();

        expect(bell.attributes("aria-label")).toBe("Notifications");

        page.props.unreadNotifications = unread;
        view.unmount();
    });

    it("is marked while the page of the notifications is open", async () => {
        const view = mount(ShellSection);
        const bell = view.get("[data-notification-bell]");

        expect(bell.attributes("aria-current")).toBeUndefined();

        page.props.navigationCurrent = ["notifications.index"];
        await nextTick();

        expect(bell.attributes("aria-current")).toBe("page");

        page.props.navigationCurrent = [];
        view.unmount();
    });

    it("names the unread count and opens the newest notifications with a link to them all", async () => {
        const view = mount(ShellSection, { attachTo: document.body });
        const bell = view.get("[data-notification-bell]");

        expect(bell.attributes("aria-label")).toBe("Notifications, 3 unread");
        expect(bell.text()).toContain("3");

        await bell.trigger("click");

        const list = document.querySelector("[data-notification-list]");
        expect(list?.querySelector("[data-notification-list-title]")?.textContent).toContain("Notifications");
        expect(list?.textContent).toContain("Task done");
        expect(list?.querySelector("a[href='/notifications']")?.textContent).toContain("See all notifications");
        view.unmount();
    });

    it("follows the live count and shows no number at zero", async () => {
        const view = mount(ShellSection);

        page.props.unreadNotifications = 0;
        await view.vm.$nextTick();

        const bell = view.get("[data-notification-bell]");
        expect(bell.attributes("aria-label")).toBe("Notifications");
        expect(bell.text()).toBe("Notifications");
    });

    it("shows a notification that arrives while the page is open as a toast", async () => {
        const view = mount(ShellSection);
        const arrived = {
            key: "n2",
            label: "Plan done",
            line: "Plan 2 is done.",
            href: "/notifications/n2",
            icon: "activity",
            mark: null,
            markLabel: null,
            actions: [],
        };

        page.props.recentNotificationItems = [arrived, ...(page.props.recentNotificationItems as object[])];
        await view.vm.$nextTick();

        expect(shownToasts.value.map((toast) => toast.text)).toContain("Plan done");
    });
});
