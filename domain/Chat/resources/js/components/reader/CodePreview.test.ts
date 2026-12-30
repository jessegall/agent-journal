// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import CodePreview from "./CodePreview.vue";

afterEach(() => vi.unstubAllGlobals());

describe("CodePreview", () => {
    it("numbers every line of the code beside its text", () => {
        const view = mount(CodePreview, { props: { text: "first\nsecond\nthird", language: null } });

        expect(view.findAll("[data-code-line]").map((line) => line.attributes("data-number"))).toEqual(["1", "2", "3"]);
        expect(view.get("code").element.textContent).toBe("first\nsecond\nthird");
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
