// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { filePreview } from "@components/reader/filePreview.fixture";

const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Deferred: { props: ["data"], template: "<div><slot /></div>" },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: {} }),
    useProp: () => ({ value: { value: null } }),
    router: { visit: (url: string) => visits.push(url), reload: () => undefined, on: () => () => undefined },
}));

const { default: FileReader } = await import("./FileReader.vue");

enableAutoUnmount(afterEach);

const READER = {
    title: "notes.txt",
    fields: [{ label: "Size", value: "Text · 2 KB" }],
    sections: [],
    contextMenu: null,
    menu: null,
    textBlocks: [],
};

const CLOSE = { href: "/files", label: "Files" };

afterEach(() => {
    visits.length = 0;
    document.body.innerHTML = "";
});

describe("FileReader", () => {
    it("draws the file's name, its facts and its preview, with a close back to the grid", () => {
        const preview = filePreview({ type: "text", text: "First line" });
        const view = mount(hosted(FileReader), { props: { reader: READER, preview, close: CLOSE } });

        expect(view.get("[data-reader] h2").text()).toBe("notes.txt");
        expect(view.text()).toContain("Text · 2 KB");
        expect(view.get("[data-file-preview-text]").text()).toBe("First line");
        expect(view.get("[data-file-reader-close]").attributes("href")).toBe("/files");
    });

    it("closes with Escape", () => {
        const view = mount(hosted(FileReader), { attachTo: document.body, props: { reader: READER, close: CLOSE } });

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));

        expect(visits).toEqual(["/files"]);
        view.unmount();
    });
});
