// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FileThumbnail from "@components/display/FileThumbnail.vue";
import { filePreview } from "@components/reader/filePreview.fixture";

describe("FileThumbnail", () => {
    it("shows an image from its own address, loaded only when it scrolls into view", () => {
        const view = mount(FileThumbnail, {
            props: { preview: filePreview({ type: "image", contentHref: "/files/u1/content" }) },
        });
        const image = view.get("[data-thumbnail-image]");

        expect(image.attributes("src")).toBe("/files/u1/content");
        expect(image.attributes("loading")).toBe("lazy");
    });

    it("shows the start of a text or a Markdown file, and of code in a fixed-width font", () => {
        const markdown = mount(FileThumbnail, { props: { preview: filePreview({ type: "markdown", text: "# Notes" }) } });
        const code = mount(FileThumbnail, { props: { preview: filePreview({ type: "code", text: "<?php" }) } });

        expect(markdown.get("[data-thumbnail-text]").text()).toBe("# Notes");
        expect(code.get("[data-thumbnail-code]").text()).toBe("<?php");
    });

    it("draws a page for a PDF", () => {
        const view = mount(FileThumbnail, { props: { preview: filePreview({ type: "pdf" }) } });

        expect(view.find("[data-thumbnail-pdf]").exists()).toBe(true);
    });

    it("shows the extension of a file without a preview, too large or gone", () => {
        const types = ["none", "too-large", "missing"] as const;

        for (const type of types) {
            const view = mount(FileThumbnail, { props: { preview: filePreview({ type, extension: "ZIP" }) } });

            expect(view.get("[data-thumbnail-other]").text()).toBe("ZIP");
        }
    });
});
