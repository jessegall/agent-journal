// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import CodeThemeExample from "./CodeThemeExample.vue";

it("shows numbered code in colours, to judge the theme by", async () => {
    const view = mount(CodeThemeExample);

    await vi.waitFor(() => expect(view.find(".tok-keyword").exists()).toBe(true));

    expect(view.findAll("[data-code-line]")).toHaveLength(4);
});
