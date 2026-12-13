// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<object>()),
    router: { reload: (...options: unknown[]) => reload(...options), on: () => () => undefined },
}));

const { default: StorageDeleteDialog } = await import("./StorageDeleteDialog.vue");

const storageId = "01JAAAAAAAAAAAAAAAAAAAAAAA";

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

describe("StorageDeleteDialog", () => {
    it("reads the contents when it opens, lists its own copy's sections and offers Delete only then", async () => {
        const view = mount(hosted(StorageDeleteDialog), { attachTo: document.body, props: { storageId } });

        expect(reload).toHaveBeenCalledWith({ only: ["storageContents"], preserveErrors: true });
        expect(buttonLabels()).toEqual(["Cancel"]);

        await view.setProps({
            storageId,
            storageContents: {
                storages: [
                    {
                        storageId,
                        sections: [{ title: "New files", lines: [{ text: "notes.txt", note: "12 B" }] }],
                        deleteAction,
                    },
                    {
                        storageId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
                        sections: [{ title: "Stash", lines: [{ text: "stash@{0}", note: "" }] }],
                        deleteAction,
                    },
                ],
            },
        });

        const contents = document.body.querySelector("[data-storage-contents]")?.textContent ?? "";

        expect(contents).toContain("notes.txt");
        expect(contents).not.toContain("stash@{0}");
        expect(buttonLabels()).toEqual(["Cancel", "Delete"]);
        view.unmount();
    });
});
