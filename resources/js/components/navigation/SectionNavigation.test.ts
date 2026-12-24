// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: {
        props: { href: String, preserveScroll: Boolean },
        template: "<a :href='href' :data-preserve='String(preserveScroll)'><slot /></a>",
    },
}));

const { default: SectionNavigation } = await import("./SectionNavigation.vue");

describe("SectionNavigation", () => {
    it("makes its links keep the scroll position", () => {
        const wrapper = mount(SectionNavigation, {
            props: {
                label: "Settings",
                groups: [
                    {
                        label: "General",
                        links: [
                            { label: "One", href: "/settings/one", isCurrent: true },
                            { label: "Two", href: "/settings/two", isCurrent: false },
                        ],
                    },
                ],
            },
        });

        const links = wrapper.findAll("a");

        expect(links).toHaveLength(2);
        links.forEach((link) => expect(link.attributes("data-preserve")).toBe("true"));
    });
});
