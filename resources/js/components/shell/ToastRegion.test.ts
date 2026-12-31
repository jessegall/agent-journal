// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import { shownToasts } from "@shared/toasts";

const page = reactive<{ flash: Record<string, unknown>; props: { errors?: Record<string, string> } }>({
    flash: {},
    props: {},
});

type Listener = (event: { detail: Record<string, unknown> }) => void;

const post = vi.hoisted(() => vi.fn());

const listeners: Record<string, Listener> = {};

function listen(name: string, listener: Listener): () => void {
    listeners[name] = listener;

    return () => delete listeners[name];
}

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { post, on: (name: string, listener: Listener) => listen(name, listener) },
}));

/** A visit of the method that came back with the errors. */
function answerWith(method: string, errors: Record<string, string>): void {
    listeners.start({ detail: { visit: { method } } });
    listeners.error({ detail: { errors } });
}

describe("ToastRegion", () => {
    beforeEach(() => {
        shownToasts.value = [];
        page.flash = {};
        page.props = {};
    });

    it("shows the notice a page action flashed and lets it go when its countdown ends", async () => {
        const view = mount(ToastRegion);
        expect(view.find("[data-toast]").exists()).toBe(false);

        page.flash = { notice: "Note 12 created." };
        await view.vm.$nextTick();
        expect(view.get('[role="status"]').text()).toBe("Note 12 created.");

        await view.get("[data-toast-countdown]").trigger("animationend");
        expect(view.find("[data-toast]").exists()).toBe(false);
    });

    it("offers the action that came with a notice, which is sent once it is pressed", async () => {
        const view = mount(ToastRegion);

        page.flash = { notice: "3 automations created", noticeId: "3", noticeAction: { label: "Undo", href: "/undo" } };
        await view.vm.$nextTick();
        await view.get("[data-toast-action]").trigger("click");

        expect(post).toHaveBeenCalledWith("/undo", {}, { preserveScroll: true, preserveState: true });
        expect(view.find("[data-toast]").exists()).toBe(false);
    });

    it("shows a notice once, also when a second read brings it again, and the same words anew for another action", async () => {
        const view = mount(ToastRegion);

        for (const flash of [
            { notice: "Ada dismissed", noticeId: "1" },
            {},
            { notice: "Ada dismissed", noticeId: "1" },
        ]) {
            page.flash = flash;
            await view.vm.$nextTick();
        }
        expect(view.findAll("[data-toast]")).toHaveLength(1);

        page.flash = { notice: "Ada dismissed", noticeId: "2" };
        await view.vm.$nextTick();
        expect(view.findAll("[data-toast]")).toHaveLength(2);
    });

    it("shows a refusal that is about no field each time as an alert, and leaves one that is to its form", async () => {
        const view = mount(ToastRegion);

        answerWith("post", { title: "Too long." });
        await view.vm.$nextTick();
        expect(view.find("[data-toast]").exists()).toBe(false);

        answerWith("post", { form: "The record has ended." });
        answerWith("post", { form: "The record has ended." });
        await view.vm.$nextTick();
        expect(view.findAll('[role="alert"]')).toHaveLength(2);
    });

    it("keeps quiet when a reload brings back an earlier refusal", async () => {
        const view = mount(ToastRegion);

        answerWith("get", { form: "The record has ended." });
        await view.vm.$nextTick();
        expect(view.find("[data-toast]").exists()).toBe(false);
    });
});
