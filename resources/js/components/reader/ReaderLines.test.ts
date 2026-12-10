// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ReaderLines from "@components/reader/ReaderLines.vue";

describe("ReaderLines", () => {
    it("draws each line with its note, and a line without one alone", () => {
        const view = mount(ReaderLines, { props: { lines: [{ text: "Started", note: "10:00" }, { text: "Done" }] } });
        const items = view.findAll("li");

        expect(items[0]?.text()).toBe("Started10:00");
        expect(items[1]?.findAll("span")).toHaveLength(1);
    });
});
