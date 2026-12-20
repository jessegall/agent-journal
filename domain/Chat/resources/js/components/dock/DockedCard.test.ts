// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { DockItemData } from "@generated/types/chat";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {} }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined, reload: () => undefined },
}));

const { default: DockedCard } = await import("./DockedCard.vue");

function action(label: string): DockItemData["pin"] {
    return {
        label,
        icon: null,
        href: `/actions/${label}`,
        dialog: null,
        options: [],
        isDrafted: false,
        optionsLabel: null,
        only: [],
        method: "post",
        confirm: null,
        isDownload: false,
        isDangerous: false,
        disabledReason: null,
        key: label.toLowerCase(),
    };
}

function item(key: string, isPinned = false): DockItemData {
    return {
        key,
        isPinned,
        card: {
            label: `Task ${key}`,
            title: "Fix",
            icon: "todos",
            badge: { label: "Open", tone: "busy" },
            status: "open",
            href: `/tasks/${key}`,
            contextMenu: null,
            iconStatus: null,
        },
        pin: action(isPinned ? "Unpin" : "Pin"),
        close: action("Close"),
        fromLabel: "From: Talk",
    };
}

describe("DockedCard", () => {
    it("closes through the page and says so, so the dock can move the focus on", async () => {
        const shown = mount(hosted(DockedCard), { props: { item: item("1"), openLabel: "Open" } });

        await shown.get("[data-dock-close]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/Close");
        expect(shown.findComponent(DockedCard).emitted("closed")).toHaveLength(1);
    });
});
