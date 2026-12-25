// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { fileTile } from "../../testing/filePreview";

const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href' tabindex='0'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    router: { visit: (url: string) => visits.push(url), reload: () => undefined },
}));

const { default: TileGrid } = await import("./TileGrid.vue");

const TILES = [fileTile("first"), fileTile("second"), fileTile("third")];

describe("TileGrid", () => {
    it("draws a tile per item with its thumbnail and marks the selected one", () => {
        const view = mount(TileGrid, { props: { tiles: TILES, selectedKey: "second", sections: [] } });
        const tiles = view.findAll("[data-tile]");

        expect(tiles).toHaveLength(3);
        expect(tiles.map((tile) => tile.attributes("aria-current"))).toEqual([undefined, "true", undefined]);
        expect(view.findAll("[data-thumbnail-text]")).toHaveLength(3);
    });

    it("opens the next tile with the down arrow and the previous one with the up arrow, and moves the focus", async () => {
        visits.length = 0;
        const view = mount(TileGrid, {
            attachTo: document.body,
            props: { tiles: TILES, selectedKey: "second", sections: [] },
        });

        await view.get('[data-tile="second"]').trigger("keydown", { key: "ArrowDown" });
        await flushPromises();

        expect(visits).toEqual(["/files/third"]);
        expect(document.activeElement?.getAttribute("data-tile")).toBe("third");

        await view.get('[data-tile="second"]').trigger("keydown", { key: "ArrowUp" });

        expect(visits).toEqual(["/files/third", "/files/first"]);
        view.unmount();
    });

    it("goes no further than the last tile", async () => {
        visits.length = 0;
        const view = mount(TileGrid, { props: { tiles: TILES, selectedKey: "third", sections: [] } });

        await view.get('[data-tile="third"]').trigger("keydown", { key: "ArrowRight" });

        expect(visits).toEqual([]);
    });

    it("draws a grid under the heading of each section, and the keys go on from one to the next", async () => {
        visits.length = 0;
        const sections = [
            {
                key: "images",
                label: "Images",
                total: 1,
                isRest: false,
                isFolding: false,
                isFolded: false,
                hiddenGroupCount: 0,
            },
            {
                key: "documents",
                label: "Documents",
                total: 2,
                isRest: false,
                isFolding: false,
                isFolded: false,
                hiddenGroupCount: 0,
            },
        ];
        const tiles = [
            fileTile("first", { section: "images" }),
            fileTile("second", { section: "documents" }),
            fileTile("third", { section: "documents" }),
        ];
        const view = mount(TileGrid, { attachTo: document.body, props: { tiles, selectedKey: null, sections } });

        expect(view.findAll("[data-list-group]").map((heading) => heading.text())).toEqual(["Images1", "Documents2"]);
        expect(view.findAll("[data-tile-grid]").map((grid) => grid.findAll("[data-tile]").length)).toEqual([1, 2]);

        await view.get('[data-tile="first"]').trigger("keydown", { key: "ArrowRight" });
        await flushPromises();

        expect(visits).toEqual(["/files/second"]);
        expect(document.activeElement?.getAttribute("data-tile")).toBe("second");
        view.unmount();
    });
});
