// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import DriverIcon from "@components/icon/DriverIcon.vue";

describe("DriverIcon", () => {
    it("draws a mark in its own colours as an image, one in the text colour as a mask, and none as the users icon", () => {
        const own = mount(DriverIcon, {
            props: { mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true } },
        });
        const masked = mount(DriverIcon, {
            props: { mark: { label: "Codex", markUrl: "/codex.svg", hasBrandColours: false } },
        });
        const none = mount(DriverIcon, { props: { mark: null } });

        expect(own.get("img").attributes("src")).toBe("/claude.svg");
        expect(masked.find("img").exists()).toBe(false);
        expect(masked.get("span").attributes("style")).toContain("/codex.svg");
        expect(none.find("svg").exists()).toBe(true);
    });

    it("draws a coloured mark in the text colour when requested", () => {
        const icon = mount(DriverIcon, {
            props: { mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true }, isMonochrome: true },
        });

        expect(icon.find("img").exists()).toBe(false);
        expect(icon.get("span").attributes("style")).toContain("/claude.svg");
    });
});
