// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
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

describe("DeleteDialog", () => {
    it("reads what would be lost when it opens, lists its own record's sections and offers Delete only then", async () => {
        const view = mount(hosted(DeleteDialog), { attachTo: document.body, props: { recordId } });

        expect(reload).toHaveBeenCalledWith({ only: ["deletions"], preserveErrors: true });
        expect(buttonLabels()).toEqual(["Cancel"]);

        await view.setProps({
            recordId,
            deletions: {
                deletions: [
                    {
                        recordId,
                        title: "Delete this copy?",
                        line: "Everything below is lost with it.",
                        sections: [{ title: "New files", lines: [{ text: "notes.txt", note: "12 B" }] }],
                        deleteAction,
                    },
                    {
                        recordId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
                        title: "Delete this project?",
                        line: "The project and its records go.",
                        sections: [{ title: "Stash", lines: [{ text: "stash@{0}", note: "" }] }],
                        deleteAction,
                    },
                ],
            },
        });

        const contents = document.body.querySelector("[data-deletion]")?.textContent ?? "";

        expect(contents).toContain("notes.txt");
        expect(contents).not.toContain("stash@{0}");
        expect(buttonLabels()).toEqual(["Cancel", "Delete"]);
        view.unmount();
    });

    it("closes once Delete is pressed, so a refusal is not hidden behind it", () => {
        const onClose = vi.fn();
        const deletion = { recordId, title: "Delete this copy?", line: "", sections: [], deleteAction };
        const props = { recordId, deletions: { deletions: [deletion] }, onClose };
        const view = mount(hosted(DeleteDialog), { attachTo: document.body, props });
        const buttons = [...document.body.querySelectorAll<HTMLElement>("[role=dialog] button")];

        buttons.find((button) => button.textContent?.trim() === "Delete")?.click();

        expect(visit).toHaveBeenCalledWith("/actions/delete", expect.objectContaining({ method: "post" }));
        expect(onClose).toHaveBeenCalledOnce();
        view.unmount();
    });
});
