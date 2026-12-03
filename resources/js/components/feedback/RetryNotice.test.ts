// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { h } from "vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";

describe("RetryNotice", () => {
    it("keeps the recovery action inside the announced notice", async () => {
        const retry = vi.fn();
        const view = mount(RetryNotice, {
            slots: {
                default: "Could not read the page",
                action: () => h("button", { onClick: retry }, "Retry"),
            },
        });

        await view.get('[role="alert"] button').trigger("click");
        expect(retry).toHaveBeenCalledOnce();
        await view.setProps({ role: "status" });
        expect(view.find('[role="alert"]').exists()).toBe(false);
        expect(view.find('[role="status"] button').exists()).toBe(true);
    });
});
