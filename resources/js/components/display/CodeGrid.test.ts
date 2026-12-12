// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import CodeGrid from "./CodeGrid.vue";

it("lists every code once", () => {
    const grid = mount(CodeGrid, { props: { codes: ["aaaa-bbbb", "cccc-dddd"] } });

    expect(grid.findAll("[data-code]").map((code) => code.text())).toEqual(["aaaa-bbbb", "cccc-dddd"]);
});
