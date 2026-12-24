// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: SectionLine } = await import("./SectionLine.vue");

describe("SectionLine", () => {
    it("shows its icon, its name with a mark beside it, the words under it and what stands at its end", () => {
        const line = mount(SectionLine, {
            props: { icon: "plug", name: "House rules", line: "1.0.0" },
            slots: { marks: "<b>New</b>", default: "<button>Review</button>" },
        });

        expect(line.text()).toBe("House rulesNew1.0.0Review");
        expect(line.find("svg").exists()).toBe(true);
        expect(line.find("a").exists()).toBe(false);
    });

    it("is a link to its address, with a button at its end that stays on top of the link", () => {
        const line = mount(SectionLine, {
            props: { name: "House rules", href: "/plugins/1" },
            slots: { default: "<button>Review</button>" },
        });

        expect(line.get("a").attributes("href")).toBe("/plugins/1");
        expect(line.get("a").classes()).toContain("after:absolute");
        expect(line.get("button").element.parentElement?.className).toContain("z-1");
    });
});
