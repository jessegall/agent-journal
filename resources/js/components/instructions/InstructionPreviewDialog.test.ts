// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";
import { nextTick } from "vue";
import { reloads } from "@shared/testing/inertiaPage";
import { bringDialogContent, closeOpenedDialog, mountOpenedDialog } from "@shared/testing/openedDialog";
import InstructionPreviewDialog from "./InstructionPreviewDialog.vue";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const preview = {
    agents: [
        {
            value: "01JA",
            label: "Ada",
            parentValue: null,
            note: null,
            isUnavailable: false,
            dangerSubmit: null,
            href: null,
            icon: null,
        },
        {
            value: "01JB",
            label: "Grace",
            parentValue: null,
            note: null,
            isUnavailable: false,
            dangerSubmit: null,
            href: null,
            icon: null,
        },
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
            isFile: false,
        },
    ],
    size: "1 KB",
    tooLongNote: null,
    forms: [],
    notes: [],
};

it("hides what agent A reads while agent B is chosen and only A's preview is there", async () => {
    const view = await mountOpenedDialog(InstructionPreviewDialog, preview);

    await view.findComponent({ name: "Select" }).vm.$emit("update:modelValue", "01JB");
    await nextTick();

    expect(reloads.at(-1)?.data).toEqual({ agent: "01JB" });
    expect(document.body.querySelector("[data-loading-fade] .opacity-0")).not.toBeNull();

    reloads.at(-1)?.onFinish?.({} as never);
    await bringDialogContent(view, { ...preview, agentId: "01JB" });

    expect(document.body.querySelector("[data-loading-fade] .opacity-100")).not.toBeNull();
    closeOpenedDialog(view);
});
