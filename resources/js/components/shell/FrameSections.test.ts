// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

const asked: (readonly string[])[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell: { menuOwners: ["Notes"] } } }),
}));

vi.mock("@layouts/domainSections", () => ({
    sectionsFor: (_place: string, owners: readonly string[]) => {
        asked.push(owners);

        return [defineComponent({ setup: () => () => h("p", { "data-frame-part": "" }, "Window") })];
    },
}));

const { default: FrameSections } = await import("./FrameSections.vue");

describe("FrameSections", () => {
    it("draws each part the running domains add to the frame", () => {
        expect(mount(FrameSections).find("[data-frame-part]").exists()).toBe(true);
        expect(asked.at(-1)).toEqual(["Notes"]);
    });
});
