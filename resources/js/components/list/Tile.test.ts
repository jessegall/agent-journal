// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { galleryTile } from "@components/reader/filePreview.fixture";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: {} }),
    router: { reload: () => undefined },
}));

const { default: Tile } = await import("./Tile.vue");

describe("Tile", () => {
    it("draws its picture, its label and its line, opening the item's address", () => {
        const view = mount(Tile, {
            props: { item: galleryTile("notes"), selected: false },
            slots: { default: "<img alt='' data-picture />" },
        });
        const link = view.get("[data-tile]");

        expect(link.attributes("href")).toBe("/files/notes");
        expect(link.find("[data-picture]").exists()).toBe(true);
        expect(view.get("[data-tile-label]").text()).toBe("notes.txt");
        expect(view.get("[data-tile-line]").text()).toBe("2 KB · Ada");
        expect(link.attributes("aria-current")).toBeUndefined();
    });

    it("marks the selected tile", () => {
        const view = mount(Tile, { props: { item: galleryTile("notes"), selected: true } });

        expect(view.get("[data-tile]").attributes("aria-current")).toBe("true");
    });
});
