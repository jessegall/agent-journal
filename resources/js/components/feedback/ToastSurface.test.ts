// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ToastSurface from "./ToastSurface.vue";

it("uses the brand surface for a completed action and keeps its message", () => {
    const toast = mount(ToastSurface, { props: { tone: "success" }, slots: { default: "Saved" } });

    expect(toast.classes()).toContain("bg-brand");
    expect(toast.classes()).toContain("text-on-brand");
    expect(toast.text()).toBe("Saved");
});
