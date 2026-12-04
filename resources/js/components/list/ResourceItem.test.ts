// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ResourceItem from "@components/list/ResourceItem.vue";

const item = { key: "library", label: "Library", line: "/projects/library", href: null, icon: "connections" as const, mark: null, markLabel: null };

describe("ResourceItem", () => {
    it("draws a record's icon, name and line, and leaves the line out in one line", () => {
        const full = mount(ResourceItem, { props: { item } });
        const oneLine = mount(ResourceItem, { props: { item, isOneLine: true } });

        expect(full.text()).toBe("Library/projects/library");
        expect(full.find("svg, [data-icon]").exists()).toBe(true);
        expect(oneLine.text()).toBe("Library");
    });
});
