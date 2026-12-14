// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import PreviewBar from "@components/reader/PreviewBar.vue";

describe("PreviewBar", () => {
    it("holds what it is given, centred when asked", () => {
        const plain = mount(PreviewBar, { slots: { default: "<span data-size>1440</span>" } });
        const centred = mount(PreviewBar, { props: { centred: true } });

        expect(plain.find("[data-size]").exists()).toBe(true);
        expect(plain.classes()).not.toContain("justify-center");
        expect(centred.classes()).toContain("justify-center");
    });
});
