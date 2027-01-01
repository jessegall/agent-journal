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
        recentNotificationItems: [
            {
                key: "n1",
                label: "Task done",
                line: "Task 7 is done.",
                href: "/notifications/n1",
                icon: "activity",
                isUnread: true,
                contextMenu: null,
                sharedWith: null,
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

// The motion keeps a removed row in the page while it fades, which happy-dom cannot play.
vi.mock("@formkit/auto-animate/vue", () => ({ vAutoAnimate: {} }));

const { default: ShellSection } = await import("./ShellSection.vue");
const { rememberAsked } = await import("@shared/askedActions");
const { shownToasts } = await import("@shared/toasts");

describe("the notifications in the sidebar", () => {
    it("shows in its panel an item for every one it counts", async () => {
        const items = page.props.recentNotificationItems as { isUnread: boolean }[];
        const alert = { measure: "memory", title: "Memory is nearly full", value: "97%", cause: null, since: null };
        const health = { alerts: [{ ...alert, href: "/settings/health/memory" }], near: [], solved: null, href: "/" };

        for (const [alerts, unread] of [
            [true, true],
            [true, false],
            [false, true],
            [false, false],
        ]) {
            page.props.health = alerts ? health : null;
            page.props.recentNotificationItems = unread ? items : [];

            const view = mount(ShellSection, { attachTo: document.body });
            const bell = view.get("[data-notification-bell]");

            await bell.trigger("click");

            const list = document.querySelector("[data-notification-list]");
            const shownAlerts = list?.querySelectorAll("[data-health-alert]").length ?? 0;
            const shownUnread = list?.querySelectorAll("[data-list-page-row]").length ?? 0;
            const expected = Number(alerts) + Number(unread);

            expect(shownAlerts + shownUnread).toBe(expected);
            expect(bell.text().replace("Notifications", "")).toBe(expected === 0 ? "" : String(expected));
            expect(list?.textContent?.includes("No notifications yet")).toBe(expected === 0);
            view.unmount();
            document.body.innerHTML = "";
        }

        page.props.health = null;
        page.props.recentNotificationItems = items;
        await nextTick();
    });

    it("names what is over its limit beside what is unread", async () => {
        page.props.health = {
            alerts: [{ measure: "memory" }, { measure: "queue" }],
            near: [],
            solved: null,
            href: "/",
        };

        const view = mount(ShellSection);
        const bell = view.get("[data-notification-bell]");

        expect(bell.text()).toContain("3");
        expect(bell.attributes("aria-label")).toBe("Notifications, 1 unread, 2 over limit");

        page.props.health = null;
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

        expect(bell.attributes("aria-label")).toBe("Notifications, 1 unread");
        expect(bell.text()).toContain("1");

        await bell.trigger("click");

        const list = document.querySelector("[data-notification-list]");
        expect(list?.querySelector("[data-notification-list-title]")?.textContent).toContain("Notifications");
        expect(list?.textContent).toContain("Task done");
        expect(list?.querySelector("a[href='/notifications']")?.textContent).toContain("See all notifications");
        view.unmount();
    });

    it("follows the live list and shows no number at zero", async () => {
        const view = mount(ShellSection);

        page.props.recentNotificationItems = [];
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

    it("keeps a deleted notification out when an older list arrives after the answer", async () => {
        const items = page.props.recentNotificationItems as object[];
        const { onSuccess, onFinish } = rememberAsked({ href: "/delete/n1", method: "post", removes: ["n1"] } as never);

        onSuccess?.({} as never);
        onFinish?.({} as never);
        page.props.recentNotificationItems = [...items];
        await nextTick();

        const view = mount(ShellSection);

        expect(view.get("[data-notification-bell]").attributes("aria-label")).toBe("Notifications");
        view.unmount();
    });
});
