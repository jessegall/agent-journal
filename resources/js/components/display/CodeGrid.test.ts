// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import CodeGrid from "@components/display/CodeGrid.vue";

describe("CodeGrid", () => {
    it("lists each code in two monospaced columns", () => {
        const grid = mount(CodeGrid, { props: { codes: ["4k7q-9xbm", "p2hd-7tna", "w8re-3vcz"], label: "Backup codes" } });

        expect(grid.findAll("[role=listitem]").map((item) => item.text())).toEqual(["4k7q-9xbm", "p2hd-7tna", "w8re-3vcz"]);
        expect(grid.classes()).toEqual(expect.arrayContaining(["grid-cols-2", "font-mono"]));
        expect(grid.attributes("aria-label")).toBe("Backup codes");
    });
});
