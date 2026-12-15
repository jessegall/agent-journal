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
        { value: "01JA", label: "Ada", parentValue: null },
        { value: "01JB", label: "Grace", parentValue: null },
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
});
