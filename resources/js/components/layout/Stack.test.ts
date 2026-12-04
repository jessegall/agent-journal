// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Stack from "@components/layout/Stack.vue";

describe("Stack", () => {
    it("puts form attributes and listeners on the native form", async () => {
        const submit = vi.fn();
        const view = mount(Stack, {
            props: { as: "form", gap: "wide" },
            attrs: { id: "workflow", onSubmit: submit },
            slots: { default: '<input name="name">' },
        });

        const form = view.get("form#workflow");
        expect(form.classes()).toContain("gap-3");
        await form.trigger("submit");
        expect(submit).toHaveBeenCalledOnce();
    });

    it("lays its children side by side and centred in a row", () => {
        const view = mount(Stack, { props: { row: true, gap: "wide" }, slots: { default: "<b>one</b><b>two</b>" } });

        expect(view.classes()).toEqual(expect.arrayContaining(["flex-row", "items-center", "gap-3"]));
        expect(view.classes()).not.toContain("flex-col");
    });
});
