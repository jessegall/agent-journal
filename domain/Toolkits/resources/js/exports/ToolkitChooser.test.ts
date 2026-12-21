// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import { translate } from "@shared/translate";
import { useImageStack } from "./useImageStack";
import type { AddableToolkitsData, ImageBlockData, ToolkitEntryListItemData } from "@generated/types/toolkits";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { hosted } = await import("@shared/testing/pageActionHost");
const { default: ToolkitChooser } = await import("./ToolkitChooser.vue");

function block(key: string): ImageBlockData {
    return { key, version: 1, name: key, href: "", commands: [], note: "", isClashing: false, isBusy: false };
}

function item(key: string, label: string, commands: string[]): ToolkitEntryListItemData {
    return {
        key,
        label,
        line: commands.join(", "),
        usage: "",
        commands,
        summary: "",
        block: block(key),
        href: "",
        icon: "layers",
        iconStatus: null,
        iconStatusLabel: null,
        isUnread: false,
        lineType: null,
        section: null,
        contextMenu: null,
        actions: [],
    };
}

const addable: AddableToolkitsData = {
    title: "Toolkits",
    openToolkits: { label: "Open Toolkits", href: "/toolkits" } as AddableToolkitsData["openToolkits"],
    items: [item("search", "Search", ["rg", "fd"]), item("data", "Data work", ["duckdb", "qsv"])],
};

function draw(items: ToolkitEntryListItemData[] = addable.items) {
    return mount(hosted(ToolkitChooser), { props: { addable: { ...addable, items } } });
}

describe("ToolkitChooser", () => {
    const stack = useImageStack();

    beforeEach(() => {
        stack.open("researcher", [block("search")]);
        stack.reset();
    });

    it("adds a toolkit to the open image with its Add, and offers none on a toolkit the image already has", async () => {
        const view = draw();
        const data = view.get('[data-toolkit-card="data"]');

        expect(view.get('[data-toolkit-card="search"]').find("[data-toolkit-add]").exists()).toBe(false);

        await data.get("[data-toolkit-add]").trigger("click");

        expect(stack.pins.value).toEqual(["data@1", "search@1"]);
        expect(stack.isAdded("data")).toBe(true);
    });

    it("shows only the toolkits not added yet when asked", async () => {
        const view = draw();

        await view.findAll('[role="radio"]')[1].trigger("click");
        await nextTick();

        expect(view.findAll("[data-toolkit-card]").map((card) => card.attributes("data-toolkit-card"))).toEqual([
            "data",
        ]);
    });

    it("names the searched words only when something was searched", async () => {
        const view = draw([]);

        expect(view.text()).toContain(translate("toolkits.frontend.editor.none_to_add"));

        await view.get("input").setValue("rg");
        await nextTick();

        expect(view.text()).toContain(translate("toolkits.frontend.editor.none", { words: "rg" }));
    });

    it("finds a toolkit by a command it gives", async () => {
        const view = draw();

        await view.get("input").setValue("rg");
        await nextTick();

        expect(view.findAll("[data-toolkit-choice]").map((row) => row.text())).toEqual([
            expect.stringContaining("Search"),
        ]);
    });
});
