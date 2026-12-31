// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { router } from "@inertiajs/vue3";
import { h } from "vue";
import { describe, expect, it, vi } from "vitest";
import InnerLink from "@components/button/InnerLink.vue";

vi.mock("@inertiajs/vue3", () => ({ router: { visit: vi.fn() } }));

describe("InnerLink", () => {
    it("visits its own address and leaves what stands around it alone", async () => {
        const around = vi.fn();
        const wrapper = mount(() => h("div", { onClick: around }, [h(InnerLink, { href: "/b" }, () => "Ada")]));

        await wrapper.get("[data-inner-link]").trigger("click");

        expect(wrapper.text()).toBe("Ada");
        expect(router.visit).toHaveBeenCalledWith("/b", { preserveScroll: true, preserveState: true });
        expect(around).not.toHaveBeenCalled();
    });
});
