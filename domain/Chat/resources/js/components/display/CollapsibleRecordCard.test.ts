// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { RecordCardData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: CollapsibleRecordCard } = await import("./CollapsibleRecordCard.vue");

const card: RecordCardData = {
    label: "Command",
    title: "npm run build",
    icon: "command",
    badge: { label: "Running", tone: "busy" },
    status: "open",
    href: "/notes/1/terminal",
    contextMenu: null,
    iconStatus: "working",
    action: null,
    isActionForWriters: false,
};

describe("CollapsibleRecordCard", () => {
    it("folds to its line and opens again by its line, naming its state for a screen reader", async () => {
        const shown = mount(CollapsibleRecordCard, {
            props: { card, open: true, "onUpdate:open": (isOpen: boolean) => shown.setProps({ open: isOpen }) },
        });
        const toggle = shown.get("[data-record-card-toggle]");

        expect(toggle.attributes("aria-label")).toBe("Command: npm run build, Running");

        await toggle.trigger("click");

        expect(toggle.attributes("aria-expanded")).toBe("false");
        expect(shown.get("[data-fold-region] > div").attributes("inert")).toBeDefined();
    });

    it("opens the record by its title without folding", async () => {
        const shown = mount(CollapsibleRecordCard, { props: { card, open: true } });
        const title = shown.get("[data-record-card-line-title]");

        await title.trigger("click");

        expect(title.attributes("href")).toBe(card.href);
        expect(shown.emitted("update:open")).toBeUndefined();
        expect(shown.get("[data-record-card-toggle]").find("a").exists()).toBe(false);
    });

    it("opens the record by its title where it stands in the chat itself too", () => {
        const shown = mount(CollapsibleRecordCard, {
            props: { card: { ...card, standsInChat: true, iconStatus: "cancelled" }, open: false },
        });

        expect(shown.get("[data-record-card-line-title]").text()).toBe(card.title);
        expect(shown.get("[data-record-card-line-title]").attributes("href")).toBe(card.href);
        expect(shown.get("[data-record-card-label]").text()).toBe(card.label);
        expect(shown.get("[data-record-card-toggle]").attributes("aria-label")).toBe("Command: npm run build, Running");
    });

    it("says in words how long a record that ended ran, in the colour of how it ended", () => {
        const value = { text: null, elapsedMs: 8000, isCounting: false, phrase: "Failed after :time", tone: "danger" };
        const shown = mount(CollapsibleRecordCard, {
            props: { card: { ...card, value } as RecordCardData, open: false },
        });

        expect(shown.get("[data-record-card-value]").text()).toBe("Failed after 8 s");
        expect(shown.get("[data-record-card-value]").classes()).toContain("text-danger");
    });

    it("washes once in its state's colour when its record's state changes, not when it is first drawn", async () => {
        const shown = mount(CollapsibleRecordCard, { props: { card, open: false } });

        expect(shown.find(".record-card-wash").exists()).toBe(false);

        await shown.setProps({ card: { ...card, iconStatus: "done", badge: { label: "Succeeded", tone: "good" } } });

        expect(shown.get(".record-card-wash").classes()).toContain("bg-tone-good");
    });
});
