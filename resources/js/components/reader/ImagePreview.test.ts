// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ImagePreview from "@components/reader/ImagePreview.vue";

describe("ImagePreview", () => {
    it("fits the image into the pane, and shows it at its actual size when chosen", async () => {
        const view = mount(ImagePreview, { props: { src: "/files/u1/content", name: "screen.png" } });
        const image = view.get("[data-image]");

        expect(image.attributes("alt")).toBe("screen.png");
        expect(image.classes()).toContain("object-contain");

        await view.findAll('[role="radio"]')[1].trigger("click");

        expect(view.get("[data-image]").classes()).toContain("max-w-none");
    });

    it("shows the image's size in pixels once it has loaded", async () => {
        const view = mount(ImagePreview, { props: { src: "/files/u1/content", name: "screen.png" } });
        const image = view.get("[data-image]").element as HTMLImageElement;

        Object.defineProperty(image, "naturalWidth", { value: 1440 });
        Object.defineProperty(image, "naturalHeight", { value: 900 });
        await view.get("[data-image]").trigger("load");

        expect(view.get("[data-image-pixels]").text()).toContain("1440");
        expect(view.get("[data-image-pixels]").text()).toContain("900");
    });
});
