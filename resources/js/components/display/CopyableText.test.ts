// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: { shell } }) }));

const { default: CopyableText } = await import("./CopyableText.vue");

describe("CopyableText", () => {
    it("copies its text and says so", async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);

        vi.stubGlobal("navigator", { clipboard: { writeText } });

        const view = mount(CopyableText, { props: { text: "journal" } });

        expect(view.get("code").text()).toBe("journal");

        const before = view.get("button").text();

        await view.get("button").trigger("click");
        await flushPromises();

        expect(writeText).toHaveBeenCalledWith("journal");
        expect(view.get("button").text()).not.toBe(before);
    });
});
