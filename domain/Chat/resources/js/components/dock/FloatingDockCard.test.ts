// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { menuHosted } from "@shared/testing/pageActionHost";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    router: { visit: () => undefined, reload: () => undefined, on: () => () => undefined },
}));

const { default: FloatingDockCard } = await import("./FloatingDockCard.vue");

const item = {
    key: "card-1",
    isPinned: false,
    fromLabel: "From: Talk",
    card: {
        label: "Task 1",
        title: "Fix",
        icon: "todos" as const,
        badge: { label: "Open", tone: "busy" as const },
        status: "open" as const,
        href: "/tasks/1",
        contextMenu: null,
    },
    pin: {} as never,
    close: {} as never,
};

const props = {
    item,
    position: { left: 10, top: 10, width: 360, height: 260 },
    isAtBottom: false,
    switchOptions: [],
    chosenKey: null,
};

describe("FloatingDockCard", () => {
    it("carries its title menu's mark and passes Dock back on", async () => {
        const shown = mount(menuHosted(FloatingDockCard), { props });

        expect(shown.get("[data-floating-dock-card]").attributes("data-context-menu")).toMatch(/^instance\//);

        await shown.get("[data-dock-back]").trigger("click");

        expect(shown.findComponent(FloatingDockCard).emitted("dockBack")).toHaveLength(1);
    });

    it("gives its title the focus for moving and resizing by keys", () => {
        const shown = mount(menuHosted(FloatingDockCard), { props, attachTo: document.body });

        (shown.findComponent(FloatingDockCard).vm as unknown as { focusTitle: () => void }).focusTitle();

        expect(document.activeElement?.hasAttribute("data-window-title")).toBe(true);
        shown.unmount();
    });
});
