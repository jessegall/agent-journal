// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { hosted } from "@shared/testing/pageActionHost";
import { navigated } from "@shared/testing/recordNavigation";
import { filePreview } from "../../testing/filePreview";

const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Deferred: { props: ["data"], template: "<div><slot /></div>" },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    useProp: () => ({ value: { value: null } }),
    router: { visit: (url: string) => visits.push(url), reload: () => undefined, on: () => () => undefined },
}));

const { default: FileReader } = await import("./FileReader.vue");

enableAutoUnmount(afterEach);

const READER = {
    title: "notes.txt",
    fields: [{ label: "Size", value: "2 KB" }],
    sections: [],
    settings: [],
    pills: [],
    factSections: [],
    notices: [],
    facts: [],
    contextMenu: null,
    menu: null,
    textBlocks: [],
};

const CLOSE = { href: "/files" };

afterEach(() => {
    visits.length = 0;
    document.body.innerHTML = "";
});

describe("FileReader", () => {
    it("draws the file's name, its facts and its preview in the main column, with a close back to the grid", () => {
        const preview = filePreview({ type: "text", text: "First line" });
        const view = mount(hosted(navigated(FileReader, { close: CLOSE })), { props: { reader: READER, preview } });

        expect(view.get("[data-reader] h2").text()).toBe("notes.txt");
        expect(view.text()).toContain("2 KB");
        expect(view.get("[data-reader-main] [data-file-preview-text]").text()).toBe("First line");
        expect(view.get("a[data-record-close]").attributes("href")).toBe("/files");
    });

    it("closes with Escape", () => {
        const view = mount(hosted(navigated(FileReader, { close: CLOSE })), {
            attachTo: document.body,
            props: { reader: READER },
        });

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));

        expect(visits).toEqual(["/files"]);
        view.unmount();
    });
});
