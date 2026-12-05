// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { h } from "vue";
import SetupLayout from "./SetupLayout.vue";

const useLiveConnection = vi.hoisted(() => vi.fn());

vi.mock("@/composables/useLiveConnection", () => ({ useLiveConnection }));

describe("the setup layout", () => {
    it("keeps the live connection and draws the step it holds", () => {
        const view = mount(SetupLayout, { slots: { default: () => h("p", { "data-step": "" }, "A step") } });

        expect(useLiveConnection).toHaveBeenCalledOnce();
        expect(view.find("[data-step]").exists()).toBe(true);
    });
});
