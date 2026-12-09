// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FieldPair from "@components/form/FieldPair.vue";

describe("FieldPair", () => {
    it("lays its two fields out in two equal columns", () => {
        const pair = mount(FieldPair, { slots: { default: "<input id='first' /><input id='last' />" } });

        expect(pair.classes()).toEqual(expect.arrayContaining(["grid", "grid-cols-2", "gap-3"]));
        expect(pair.findAll("input")).toHaveLength(2);
    });
});
