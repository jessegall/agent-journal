// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ColumnNames from "./ColumnNames.vue";

describe("ColumnNames", () => {
    it("names the columns after the first one, the last to the right", () => {
        const shown = mount(ColumnNames, { props: { names: ["Book", "Pages"] } });

        const spans = shown.findAll("span");

        expect(spans.map((span) => span.text())).toEqual(["", "Book", "Pages"]);
        expect(spans[2]!.classes()).toContain("text-right");
    });
});
