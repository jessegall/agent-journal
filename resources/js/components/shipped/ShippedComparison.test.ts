// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { ShippedPartData, ShippedStateData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
}));

const { default: ShippedComparison } = await import("@components/shipped/ShippedComparison.vue");

const take = { key: "take", label: "Take it", options: [], isDangerous: false };

const state = {
    isNewVersion: true,
    mark: "New version",
    mineLabel: "Yours",
    originalLabel: "New version",
    staysLabel: "Stays yours",
    reset: null,
    take,
    keep: null,
} as unknown as ShippedStateData;

const run = (text: string, isDifferent: boolean, foldedLabel: string | null = null) => ({
    lines: [{ text, isDifferent }],
    foldedLabel,
});

const parts = [
    {
        part: "brief",
        label: "Brief",
        summary: "Mine.",
        mine: [run("Mine.", true), run("Same.", false, "5 lines the same")],
        original: [run("New.", true)],
        hasNewVersion: true,
        take,
        keep: null,
    },
    { part: "choices", label: "Models", summary: "Sonnet · High", mine: [], original: [], hasNewVersion: false },
] as unknown as ShippedPartData[];

function shown() {
    return mount(hosted(defineComponent(() => () => h(ShippedComparison, { name: "Builder", state, parts }))));
}

describe("ShippedComparison", () => {
    it("marks the different lines of both sides and says what stays the user's", () => {
        const view = shown();

        expect(view.findAll("[data-shipped-different]").map((line) => line.text())).toEqual(["Mine.", "New."]);
        expect(view.text()).toContain("Stays yours");
        expect(view.text()).toContain("Sonnet · High");
    });

    it("opens a folded stretch of equal lines", async () => {
        const view = shown();

        expect(view.text()).not.toContain("Same.");

        await view.get("[data-shipped-fold]").trigger("click");

        expect(view.text()).toContain("Same.");
    });
});
