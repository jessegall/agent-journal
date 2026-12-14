// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import ToastRegion from "@components/shell/ToastRegion.vue";

const page = reactive<{ flash: Record<string, unknown>; props: { errors?: Record<string, string> } }>({
    flash: {},
    props: {},
});

type Listener = (event: { detail: Record<string, unknown> }) => void;

const listeners: Record<string, Listener> = {};

function listen(name: string, listener: Listener): () => void {
    listeners[name] = listener;

    return () => delete listeners[name];
}

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { on: (name: string, listener: Listener) => listen(name, listener) },
}));

/** A visit of the method that came back with the errors. */
function answerWith(method: string, errors: Record<string, string>): void {
    listeners.start({ detail: { visit: { method } } });
    listeners.error({ detail: { errors } });
}

describe("ToastRegion", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        page.flash = {};
        page.props = {};
    });

    afterEach(() => {
        vi.runAllTimers();
        vi.useRealTimers();
    });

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

    it("shows a refusal that is about no field each time, and leaves one that is to its form", async () => {
        const view = mount(ToastRegion);

        answerWith("post", { title: "Too long." });
        await view.vm.$nextTick();
        expect(view.find('[role="status"]').exists()).toBe(false);

        answerWith("post", { form: "The record has ended." });
        await view.vm.$nextTick();
        expect(view.get('[role="status"]').text()).toBe("The record has ended.");

        vi.advanceTimersByTime(4000);
        answerWith("post", { form: "The record has ended." });
        await view.vm.$nextTick();
        expect(view.get('[role="status"]').text()).toBe("The record has ended.");
    });

    it("keeps quiet when a reload brings back an earlier refusal", async () => {
        const view = mount(ToastRegion);

        answerWith("get", { form: "The record has ended." });
        await view.vm.$nextTick();
        expect(view.find('[role="status"]').exists()).toBe(false);
    });
});
