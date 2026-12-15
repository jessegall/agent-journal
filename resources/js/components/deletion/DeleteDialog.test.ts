// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";

const reload = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<object>()),
    router: {
        reload: (...options: unknown[]) => reload(...options),
        visit: (...options: unknown[]) => visit(...options),
        on: () => () => undefined,
    },
}));

const { default: DeleteDialog } = await import("./DeleteDialog.vue");

const recordId = "01JAAAAAAAAAAAAAAAAAAAAAAA";

const deleteAction = {
    label: "Delete",
    icon: null,
    href: "/actions/delete",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
};

/** The labels of the dialog's buttons that show text, in order. */
function buttonLabels(): string[] {
    const buttons = [...document.body.querySelectorAll("[role=dialog] button, [role=dialog] a")];

    return buttons.map((button) => button.textContent?.trim() ?? "").filter((label) => label !== "");
}

const deletion = {
    recordId,
    title: "Delete this copy?",
    line: "Everything below is lost with it.",
    sections: [{ title: "New files", lines: [{ text: "notes.txt", note: "12 B" }] }],
    deleteAction,
};

describe("DeleteDialog", () => {
    it("reads what would be lost with its record alone when it opens and offers Delete only then", async () => {
        reload.mockClear();

        const view = mount(hosted(DeleteDialog), { attachTo: document.body, props: { recordId } });
        const read = reload.mock.calls[0]?.[0];

        expect(read).toMatchObject({ only: ["deletion"], data: { record: recordId } });
        expect(buttonLabels()).toEqual(["Cancel"]);

        await view.setProps({ recordId, deletion });
        read.onSuccess();
        await nextTick();

        const contents = document.body.querySelector("[data-deletion]")?.textContent ?? "";

        expect(contents).toContain("notes.txt");
        expect(buttonLabels()).toEqual(["Cancel", "Delete"]);
        view.unmount();
    });

    it("closes once Delete is pressed, so a refusal is not hidden behind it", async () => {
        reload.mockClear();

        const onClose = vi.fn();
        const props = { recordId, deletion: { ...deletion, line: "", sections: [] }, onClose };
        const view = mount(hosted(DeleteDialog), { attachTo: document.body, props });

        reload.mock.calls[0]?.[0].onSuccess();
        await nextTick();

        const buttons = [...document.body.querySelectorAll<HTMLElement>("[role=dialog] button")];

        buttons.find((button) => button.textContent?.trim() === "Delete")?.click();

        expect(visit).toHaveBeenCalledWith("/actions/delete", expect.objectContaining({ method: "post" }));
        expect(onClose).toHaveBeenCalledOnce();
        view.unmount();
    });
});
