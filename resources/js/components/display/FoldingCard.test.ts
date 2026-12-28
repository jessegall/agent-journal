// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: FoldingCard } = await import("./FoldingCard.vue");

const CARD = {
    label: "Test",
    title: "make test",
    icon: "command" as const,
    state: { label: "Running", tone: "busy" as const },
    hasBody: true,
    open: false,
};

describe("FoldingCard", () => {
    it("opens by a button over its whole line, which the keyboard reaches too", async () => {
        const card = mount(FoldingCard, { props: CARD, slots: { default: "Output" } });
        const toggle = card.get("[data-record-card-toggle]");

        expect(toggle.element.tagName).toBe("BUTTON");
        expect(toggle.attributes("aria-label")).toBe("Test: make test, Running");

        await toggle.trigger("click");

        expect(card.emitted("update:open")).toEqual([[true]]);
    });

    it("has a title that is no link when it opens in place", () => {
        const card = mount(FoldingCard, { props: CARD });

        expect(card.find("a").exists()).toBe(false);
        expect(card.get("[data-record-card-line-title]").text()).toBe("make test");
    });

    it("has room for facts under its line only when they are given, and they open the card too", async () => {
        const plain = mount(FoldingCard, { props: CARD });
        const full = mount(FoldingCard, {
            props: CARD,
            slots: { facts: `<template #facts="{ toggle }"><i @click="toggle">Ada</i></template>` },
        });

        expect(plain.find("[data-card-facts]").exists()).toBe(false);
        expect(full.get("[data-card-facts]").text()).toBe("Ada");

        await full.get("[data-card-facts] i").trigger("click");

        expect(full.emitted("update:open")).toEqual([[true]]);
    });
});
