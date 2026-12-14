// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { galleryTile } from "@components/reader/filePreview.fixture";

const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href' tabindex='0'><slot /></a>" },
    usePage: () => ({ props: {} }),
    router: { visit: (url: string) => visits.push(url), reload: () => undefined },
}));

const { default: TileGrid } = await import("./TileGrid.vue");

const TILES = [galleryTile("first"), galleryTile("second"), galleryTile("third")];

describe("TileGrid", () => {
    it("draws a tile per item with its thumbnail and marks the selected one", () => {
        const view = mount(TileGrid, { props: { tiles: TILES, selectedKey: "second" } });
        const tiles = view.findAll("[data-tile]");

        expect(tiles).toHaveLength(3);
        expect(tiles.map((tile) => tile.attributes("aria-current"))).toEqual([undefined, "true", undefined]);
        expect(view.findAll("[data-thumbnail-text]")).toHaveLength(3);
    });

    it("opens the next tile with the down arrow and the previous one with the up arrow, and moves the focus", async () => {
        visits.length = 0;
        const view = mount(TileGrid, { attachTo: document.body, props: { tiles: TILES, selectedKey: "second" } });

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
        const view = mount(TileGrid, { props: { tiles: TILES, selectedKey: "third" } });

        await view.get('[data-tile="third"]').trigger("keydown", { key: "ArrowRight" });

        expect(visits).toEqual([]);
    });
});
