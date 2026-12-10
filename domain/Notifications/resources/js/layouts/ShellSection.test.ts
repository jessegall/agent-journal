// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

const page = reactive<{ props: Record<string, unknown> }>({
    props: {
        notificationBell: { label: "Notifications", unreadLabel: "unread", href: "/notifications" },
        unreadNotifications: 3,
    },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup: (props, { slots, attrs }) => () => h("a", { ...attrs, href: props.href }, slots.default?.()),
    }),
}));

const { default: ShellSection } = await import("./ShellSection.vue");

describe("the notification bell", () => {
    it("links to the notifications page and names the unread count", () => {
        const bell = mount(ShellSection).get("[data-notification-bell]");

        expect(bell.attributes("href")).toBe("/notifications");
        expect(bell.attributes("aria-label")).toBe("Notifications, 3 unread");
        expect(bell.text()).toContain("3");
    });

    it("follows the live count and shows no number at zero", async () => {
        const view = mount(ShellSection);

        page.props.unreadNotifications = 0;
        await view.vm.$nextTick();

        const bell = view.get("[data-notification-bell]");
        expect(bell.attributes("aria-label")).toBe("Notifications");
        expect(bell.text()).toBe("");
    });

    it("draws nothing while the server has not sent the bell", () => {
        page.props.notificationBell = undefined;

        expect(mount(ShellSection).find("[data-notification-bell]").exists()).toBe(false);
    });
});
