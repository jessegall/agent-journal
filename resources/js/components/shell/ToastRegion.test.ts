// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import ToastRegion from "@components/shell/ToastRegion.vue";

const page = reactive<{ flash: Record<string, unknown>; props: { errors?: Record<string, string> } }>({
    flash: {},
    props: {},
});

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

describe("ToastRegion", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        page.flash = {};
        page.props = {};
    });

    afterEach(() => vi.useRealTimers());

    it("shows the notice a page action flashed and hides it after a few seconds", async () => {
        const view = mount(ToastRegion);
        expect(view.find('[role="status"]').exists()).toBe(false);

        page.flash = { notice: "Note 12 created." };
        await view.vm.$nextTick();
        expect(view.get('[role="status"]').text()).toBe("Note 12 created.");

        vi.advanceTimersByTime(4000);
        await view.vm.$nextTick();
        expect(view.find('[role="status"]').exists()).toBe(false);
    });

    it("shows a refusal that is about no field, and leaves one that is to its form", async () => {
        const view = mount(ToastRegion);

        page.props = { errors: { title: "Too long." } };
        await view.vm.$nextTick();
        expect(view.find('[role="status"]').exists()).toBe(false);

        page.props = { errors: { form: "The record has ended." } };
        await view.vm.$nextTick();
        expect(view.get('[role="status"]').text()).toBe("The record has ended.");
    });
});
