// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import CodePreview from "@components/reader/CodePreview.vue";

afterEach(() => vi.unstubAllGlobals());

describe("CodePreview", () => {
    it("numbers every line of the code", () => {
        const view = mount(CodePreview, { props: { text: "first\nsecond\nthird", language: null } });

        expect(view.get("[data-code-numbers]").text()).toBe("1\n2\n3");
        expect(view.get("[data-code-numbers]").attributes("aria-hidden")).toBe("true");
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
