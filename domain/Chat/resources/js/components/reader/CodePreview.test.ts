// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import CodePreview from "./CodePreview.vue";

afterEach(() => vi.unstubAllGlobals());

describe("CodePreview", () => {
    it("shows the code as a whole file", async () => {
        const view = mount(CodePreview, { props: { text: "first\nsecond\nthird", language: null } });

        await vi.waitFor(() => expect(view.findAll(".cm-line")).toHaveLength(3));

        expect(view.findAll(".cm-line").map((line) => line.text())).toEqual(["first", "second", "third"]);
    });

    it("copies the whole code, its lines kept", async () => {
        const writeText = vi.fn(() => Promise.resolve());
        vi.stubGlobal("navigator", { clipboard: { writeText } });
        const view = mount(CodePreview, { props: { text: "first\n\tsecond", language: "PHP" } });

        await view.get("[data-code-copy]").trigger("click");
        await flushPromises();

        expect(writeText).toHaveBeenCalledWith("first\n\tsecond");
    });
});
