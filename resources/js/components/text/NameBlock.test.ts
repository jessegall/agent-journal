// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import NameBlock from "./NameBlock.vue";

describe("NameBlock", () => {
    it("shows a title alone, and a subline under it only when there is one", () => {
        const alone = mount(NameBlock, { props: { mono: true }, slots: { title: "Worker" } });
        const both = mount(NameBlock, { props: { mono: true }, slots: { title: "Worker", subline: "Reads files" } });

        expect(alone.get(".truncate").text()).toBe("Worker");
        expect(alone.find(".font-mono").exists()).toBe(false);
        expect(both.get(".font-mono").text()).toBe("Reads files");
    });
});
