// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import PageTabs from "./PageTabs.vue";

function tabsOf(count: number, open: number) {
    return Array.from({ length: count }, (_, index) => ({
        label: `Page ${index}`,
        href: `/pages/${index}`,
        isOpen: index === open,
    }));
}

describe("PageTabs", () => {
    it("links every page and names the open one", () => {
        const view = mount(PageTabs, { props: { tabs: tabsOf(3, 1), label: "Pages" } });

        expect(view.findAll("a").map((link) => link.text())).toEqual(["Page 0", "Page 1", "Page 2"]);
        expect(view.get('[aria-current="page"]').text()).toBe("Page 1");
    });

    it("keeps the open page in sight when there are more than four, and the others in a menu", () => {
        const view = mount(PageTabs, { props: { tabs: tabsOf(7, 5), label: "Pages" } });

        expect(view.findAll("a").map((link) => link.text())).toEqual(["Page 0", "Page 1", "Page 2", "Page 5"]);
        expect(view.find("button").exists()).toBe(true);
    });
});
