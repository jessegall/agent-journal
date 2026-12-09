// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";

describe("OutcomeMark", () => {
    it("draws a good end in the good tone, 48 px when large", () => {
        const mark = mount(OutcomeMark, { props: { tone: "good", large: true } });

        expect(mark.classes()).toEqual(expect.arrayContaining(["size-12", "bg-tone-good/12", "text-tone-good"]));
    });

    it("stays 40 px by default", () => {
        const mark = mount(OutcomeMark, { props: { tone: "success" } });

        expect(mark.classes()).toEqual(expect.arrayContaining(["size-10", "bg-brand-dim"]));
    });
});
