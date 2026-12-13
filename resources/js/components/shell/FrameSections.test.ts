// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

vi.mock("@layouts/frameSections", () => ({
    frameSections: [defineComponent({ setup: () => () => h("p", { "data-frame-part": "" }, "Window") })],
}));

const { default: FrameSections } = await import("./FrameSections.vue");

describe("FrameSections", () => {
    it("draws each part a domain adds to the frame", () => {
        expect(mount(FrameSections).find("[data-frame-part]").exists()).toBe(true);
    });
});
