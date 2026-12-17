// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it } from "vitest";
import { nextTick } from "vue";
import { useImageStack } from "../../composables/useImageStack";
import type { AddableToolkitsData, ImageBlockData, ToolkitEntryListItemData } from "@/generated/types/toolkits";

const { hosted } = await import("@shared/testing/pageActionHost");
const { default: ToolkitChooser } = await import("./ToolkitChooser.vue");

function block(key: string): ImageBlockData {
    return { key, version: 1, name: key, href: "", commands: [], note: "", isClashing: false, isBusy: false };
}

function item(key: string, label: string, line: string): ToolkitEntryListItemData {
    return {
        key,
        label,
        line,
        usage: "",
        block: block(key),
        href: "",
        icon: "layers",
        mark: null,
        markLabel: null,
        contextMenu: null,
        actions: [],
    };
}

const addable: AddableToolkitsData = {
    title: "Toolkits",
    newToolkit: { label: "New toolkit", dialog: "toolkits.create" } as AddableToolkitsData["newToolkit"],
    items: [item("search", "Search", "rg, fd"), item("data", "Data work", "duckdb, qsv")],
};

function draw() {
    return mount(hosted(ToolkitChooser), { props: { addable } });
}

describe("ToolkitChooser", () => {
    const stack = useImageStack();

    beforeEach(() => {
        stack.close();
        stack.open("researcher", [block("search")]);
    });

    it("adds a toolkit to the open image when its row is clicked, and not one the image already has", async () => {
        const view = draw();
        const rows = view.findAll("[data-toolkit-choice]");

        await rows[0].trigger("click");
        await rows[1].trigger("click");

        expect(stack.pins.value).toEqual(["data@1", "search@1"]);
        expect(stack.isAdded("data")).toBe(true);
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
