// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Icon from "./Icon.vue";

describe("Icon", () => {
    it.each(["ram", "journal"] as const)("draws the %s symbol at the requested size", (name) => {
        const icon = mount(Icon, { props: { name, size: 13 } });
        expect(icon.find("rect").exists()).toBe(true);
        expect(icon.find("path").exists()).toBe(true);
        expect(icon.attributes("style")).toContain("width: 13px");
        expect(icon.attributes("aria-hidden")).toBe("true");
    });

    it.each(["flask", "hammer", "server", "eye"] as const)("draws the %s symbol of a process type", (name) => {
        const icon = mount(Icon, { props: { name, size: 13 } });
        expect(icon.find("svg").element.children.length).toBeGreaterThan(0);
        expect(icon.attributes("aria-hidden")).toBe("true");
    });
});
