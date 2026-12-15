// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { filePreview, galleryTile } from "@components/reader/filePreview.fixture";
import { listPageLayout } from "./listPage.fixture";

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post: () => undefined }),
    setLayoutProps: () => undefined,
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, visit: () => undefined, reload: () => undefined, on: () => () => undefined },
}));

const { default: GalleryPage } = await import("./GalleryPageLayout.vue");

const TILES = [galleryTile("first"), galleryTile("second")];

/** The gallery's props: its list page layout with tiles for its items. */
function galleryLayout(given: Parameters<typeof listPageLayout>[0] = {}) {
    const layout = listPageLayout({ title: "Files", ...given });

    return { ...layout, results: { ...layout.results, items: TILES } };
}

afterEach(() => {
    localStorage.clear();
    document.body.innerHTML = "";
});

describe("GalleryPageLayout", () => {
    it("draws its items as tiles with the selected one marked, and the grid or list switch in its header", () => {
        const view = mount(hosted(GalleryPage), { props: galleryLayout({ selectedKey: "second" }) });

        expect(view.findAll("[data-tile-grid] [data-tile]")).toHaveLength(2);
        expect(view.get("[data-tile='second']").attributes("aria-current")).toBe("true");
        expect(view.find("[data-tile-view-switch]").exists()).toBe(true);
        expect(view.find("[data-list-page-items]").exists()).toBe(false);
    });

    it("draws the plain list of names once the viewer chooses the list, and remembers the choice", async () => {
        const view = mount(hosted(GalleryPage), { props: galleryLayout() });

        await view.findAll("[data-tile-view-switch] [role='radio']")[1].trigger("click");

        expect(view.find("[data-tile-grid]").exists()).toBe(false);
        expect(view.findAll("[data-list-page-row]").map((row) => row.attributes("href"))).toEqual([
            "/files/first",
            "/files/second",
        ]);
        expect(localStorage.getItem("gallery-view")).toContain("list");
    });

    it("leads an image's row in the plain list with its own picture, and any other file's with its icon", async () => {
        const thumbnail = filePreview({ type: "image", contentHref: "/files/photo/content" });
        const image = galleryTile("photo", { thumbnail });
        const layout = galleryLayout();
        const view = mount(hosted(GalleryPage), {
            props: { ...layout, results: { ...layout.results, items: [image, TILES[0]] } },
        });

        await view.findAll("[data-tile-view-switch] [role='radio']")[1].trigger("click");

        const thumbnails = view.findAll("[data-gallery-item-thumbnail] img");
        expect(thumbnails).toHaveLength(1);
        expect(thumbnails[0]!.attributes("src")).toBe("/files/photo/content");
    });

    it("draws the record a tile opened beside the grid", async () => {
        const slotComponent = { owner: null, path: "components/feedback/EmptyState" };
        const view = mount(hosted(GalleryPage), {
            props: { ...galleryLayout({ slotComponent, selectedKey: "first" }), pageProps: { title: "first.txt" } },
        });
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.get("[data-empty-state-title]").text()).toBe("first.txt");
        expect(view.findAll("[data-tile]")).toHaveLength(2);
    });
});
