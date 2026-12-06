// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Meter from "./Meter.vue";

describe("Meter", () => {
    it.each([["warn", "bg-tone-warn"], ["danger", "bg-danger"]] as const)("fills a %s meter with its tone", (tone, fill) => {
        const meter = mount(Meter, { props: { label: "Share", value: 120, valueText: "120%", tone } });
        expect(meter.attributes("aria-valuenow")).toBe("100");
        expect(meter.attributes("aria-valuetext")).toBe("120%");
        expect(meter.get(`.${fill}`).attributes("style")).toContain("width: 100%");
    });
});
