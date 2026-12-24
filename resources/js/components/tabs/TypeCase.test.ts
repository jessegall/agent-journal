// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TypeCase from "./TypeCase.vue";

function shown(type: string): string {
    return mount(TypeCase, {
        props: { item: { type } },
        slots: { message: ({ item }: { item: { type: string } }) => `item of ${item.type}`, card: () => "card" },
    }).text();
}

describe("TypeCase", () => {
    it("shows the slot of the type of the item, with the item", () => {
        expect(shown("message")).toBe("item of message");
        expect(shown("card")).toBe("card");
    });

    it("shows nothing for a type without a slot", () => {
        expect(shown("mark")).toBe("");
    });
});
