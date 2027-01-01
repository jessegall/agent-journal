// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import PreviewBar from "./PreviewBar.vue";

describe("PreviewBar", () => {
    it("holds what it is given", () => {
        const plain = mount(PreviewBar, { slots: { default: "<span data-size>1440</span>" } });

        expect(plain.find("[data-size]").exists()).toBe(true);
    });
});
