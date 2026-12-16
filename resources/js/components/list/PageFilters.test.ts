// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import PageFilters from "./PageFilters.vue";

describe("PageFilters", () => {
    it("shows how many records a filter holds, zero too, and nothing where the list counts none", () => {
        const view = mount(PageFilters, {
            props: {
                filters: [
                    { label: "Toolkits", href: "/toolkits", isCurrent: true, count: 5 },
                    { label: "Local", href: "/toolkits?filter=local", isCurrent: false, count: 0 },
                    { label: "All", href: "/toolkits?filter=all", isCurrent: false },
                ],
            },
        });
        const counts = view.findAll("button").map((button) => button.find("[data-filter-count]"));

        expect(counts[0]?.text()).toBe("5");
        expect(counts[1]?.text()).toBe("0");
        expect(counts[2]?.exists()).toBe(false);
    });
});
