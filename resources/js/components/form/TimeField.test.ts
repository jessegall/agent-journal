// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TimeField from "./TimeField.vue";

function fieldWith(modelValue: string) {
    return mount(TimeField, { props: { label: "Due", modelValue } });
}

describe("TimeField", () => {
    it("shows a moment in the viewer's own time", () => {
        const moment = new Date(2026, 11, 24, 9, 0).toISOString();

        expect(fieldWith(moment).get("input").element.value).toBe("2026-12-24T09:00");
    });

    it("gives the moment of the time that was picked, with its offset", async () => {
        const field = fieldWith("");

        await field.get("input").setValue("2026-12-24T09:00");

        const [given] = field.emitted("update:modelValue")!.at(-1) as [string];
        expect(given).toMatch(/\+00:00$/);
        expect(new Date(given)).toEqual(new Date(2026, 11, 24, 9, 0));
    });

    it("leaves the field empty for a text that is no time", () => {
        const field = fieldWith("tomorrow at ten");

        expect(field.emitted("update:modelValue")!.at(-1)).toEqual([""]);
    });
});
