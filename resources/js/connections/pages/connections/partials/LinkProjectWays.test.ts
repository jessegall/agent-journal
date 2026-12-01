// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const { default: LinkProjectWays } = await import("./LinkProjectWays.vue");

function ways() {
    return mount(LinkProjectWays, {
        props: { canIssueLine: true, lineHolds: [] },
        slots: { line: "<p data-line>the line</p>" },
    });
}

describe("the ways to link a project", () => {
    afterEach(() => {
        delete (window as unknown as Record<string, unknown>).showDirectoryPicker;
    });

    it("shows the folder name literally, spaces and ampersands kept, then the line to run there", async () => {
        (window as unknown as Record<string, unknown>).showDirectoryPicker = vi.fn(async () => ({
            name: "Q3 plans & notes",
        }));
        const view = ways();

        await view.get("[data-way-folder]").trigger("click");
        await flushPromises();

        expect(view.get("[data-picked-folder]").text()).toContain(
            "Open a terminal in Q3 plans & notes and run this line.",
        );
        expect(view.find("[data-line]").exists()).toBe(true);
    });

    it("says a cancelled picker made no line", async () => {
        (window as unknown as Record<string, unknown>).showDirectoryPicker = vi.fn(async () => {
            throw new DOMException("cancelled", "AbortError");
        });
        const view = ways();

        await view.get("[data-way-folder]").trigger("click");
        await flushPromises();

        expect(view.get("[data-folder-notice]").text()).toBe("No folder was chosen, so no line was made.");
        expect(view.find("[data-picked-folder]").exists()).toBe(false);
    });

    it("offers no folder choice without the picker, and the terminal line stays", () => {
        const view = ways();

        expect(view.find("[data-way-folder]").exists()).toBe(false);
        expect(view.find("[data-line]").exists()).toBe(true);
    });

    it("offers cloning a repository first while no install line can be made, and waits on the folder and the terminal", () => {
        const view = mount(LinkProjectWays, {
            props: { canIssueLine: false, lineHolds: ["Switch on connecting projects first."] },
            slots: { repository: "<form data-repository-form></form>", line: "<p data-line>the line</p>" },
        });

        expect(view.find("[data-repository-form]").exists()).toBe(true);
        expect(view.get("[data-line-hold]").text()).toContain("Switch on connecting projects first.");
        expect(view.get("[data-way-repository]").attributes("disabled")).toBeUndefined();
        expect(view.get("[data-way-terminal]").attributes("disabled")).toBeDefined();
        expect(view.find("[data-line]").exists()).toBe(false);
    });
});
