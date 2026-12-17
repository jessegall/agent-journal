// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (...options: unknown[]) => reload(...options) },
}));

const { default: InstructionPreviewDialog } = await import("./InstructionPreviewDialog.vue");

const preview = {
    agents: [
        { value: "01JA", label: "Ada", parentValue: null, note: null, isUnavailable: false, href: null , icon: null},
        { value: "01JB", label: "Grace", parentValue: null, note: null, isUnavailable: false, href: null , icon: null},
    ],
    agentId: "01JA",
    access: "Shown with the access of Ada.",
    pieces: [
        {
            key: "access",
            label: "Access",
            source: "The journal",
            size: "1 KB",
            text: "Ask first.",
            isProjectFile: false,
        },
    ],
    size: "1 KB",
    tooLongNote: null,
    forms: [],
    notes: [],
};

describe("InstructionPreviewDialog", () => {
    it("reads the preview when it opens and draws it once it arrived", async () => {
        const view = mount(InstructionPreviewDialog, { attachTo: document.body });
        const read = reload.mock.calls[0]?.[0];

        expect(read).toMatchObject({ only: ["preview"], data: {} });
        expect(document.body.querySelector("[data-instruction-preview]")).toBeNull();

        await view.setProps({ preview });
        read.onSuccess();
        await nextTick();

        expect(document.body.querySelectorAll("[data-instruction-piece]")).toHaveLength(1);
        view.unmount();
    });

    it("hides the instructions of agent A while agent B is chosen and only B's answer is not there yet", async () => {
        reload.mockClear();

        const view = mount(InstructionPreviewDialog, { attachTo: document.body, props: { preview } });

        reload.mock.calls[0]?.[0].onSuccess();
        reload.mock.calls[0]?.[0].onFinish();
        await nextTick();
        expect(document.body.querySelector("[data-loading-fade] .opacity-100")).not.toBeNull();

        await view.findComponent({ name: "Select" }).vm.$emit("update:modelValue", "01JB");
        await nextTick();

        expect(document.body.querySelector("[data-loading-fade] .opacity-0")).not.toBeNull();

        await view.setProps({ preview: { ...preview, agentId: "01JB" } });
        reload.mock.calls.at(-1)?.[0].onFinish();
        await nextTick();

        expect(document.body.querySelector("[data-loading-fade] .opacity-100")).not.toBeNull();
        view.unmount();
    });
});
