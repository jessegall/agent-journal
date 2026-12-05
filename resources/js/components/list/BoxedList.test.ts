// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import BoxedList from "./BoxedList.vue";

describe("a boxed list", () => {
    it("draws each item through its slot, one row each", () => {
        const items = [{ id: "a" }, { id: "b" }];
        const view = mount(BoxedList, {
            props: { items, keyOf: (item: unknown) => (item as { id: string }).id },
            slots: { default: "<template #default=\"{ item }\">{{ item.id }}</template>" },
        });

        expect(view.findAll("li").map((row) => row.text())).toEqual(["a", "b"]);
    });
});
