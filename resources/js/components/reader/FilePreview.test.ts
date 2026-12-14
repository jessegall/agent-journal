// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { filePreview } from "./filePreview.fixture";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: FilePreview } = await import("./FilePreview.vue");

const DOWNLOAD = {
    label: "Download",
    icon: null,
    href: "/files/u1",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "get" as const,
    confirm: null,
    isDownload: true,
    isDangerous: false,
    disabledReason: null,
    key: "/files/u1",
};

describe("FilePreview", () => {
    it("reads Markdown as a page from the HTML the server made safe", () => {
        const view = mount(FilePreview, {
            props: { preview: filePreview({ type: "markdown", html: "<h1>Release notes</h1>" }) },
        });

        expect(view.get("[data-file-preview-markdown] h1").text()).toBe("Release notes");
    });

    it("draws code as numbered lines under its language", () => {
        const view = mount(FilePreview, {
            props: { preview: filePreview({ type: "code", text: "<?php\necho 1;", language: "PHP" }) },
        });

        expect(view.get("[data-code-numbers]").text()).toBe("1\n2");
        expect(view.get("[data-code-text]").text()).toBe("<?php\necho 1;");
        expect(view.get("[data-caption]").text()).toContain("PHP");
    });

    it("loads an image from its own address", () => {
        const view = mount(FilePreview, {
            props: { preview: filePreview({ type: "image", contentHref: "/files/u1/content" }) },
        });

        expect(view.get("[data-image]").attributes("src")).toBe("/files/u1/content");
    });

    it("shows a PDF from its own address at its first page", () => {
        const view = mount(FilePreview, {
            props: { preview: filePreview({ type: "pdf", contentHref: "/files/u1/content" }) },
        });

        expect(view.get("[data-pdf-frame]").attributes("src")).toMatch(/^\/files\/u1\/content#page=1&/);
    });

    it("says why a file shows nothing and offers its download", () => {
        const notice = { icon: "file" as const, title: "No preview", text: "ZIP file, 24 MB." };
        const view = mount(FilePreview, {
            props: { preview: filePreview({ type: "none", notice, download: DOWNLOAD }) },
        });

        expect(view.get("[data-file-preview-notice]").text()).toContain("ZIP file, 24 MB.");
        expect(view.get("a[download]").attributes("href")).toBe("/files/u1");
    });

    it("offers no download for a file whose copy is gone", () => {
        const notice = { icon: "file" as const, title: "Gone", text: "Ask for it again." };
        const view = mount(FilePreview, { props: { preview: filePreview({ type: "missing", notice }) } });

        expect(view.find("[data-file-preview-notice]").exists()).toBe(true);
        expect(view.find("a[download]").exists()).toBe(false);
    });
});
