// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PageActionButton from "@components/button/PageActionButton.vue";
import CreationField from "@components/dialog/CreationField.vue";
import DeleteDialog from "./DeleteDialog.vue";

const DELETE = { label: "Delete", href: "http://journal.test/actions/delete?agreedDigest=1", isDangerous: true };

const CHOICE = {
    name: "destination",
    label: "Where its 3 unfinished tasks go",
    type: "choice",
    value: "none",
    options: [
        { value: "none", label: "No project" },
        { value: "01B", label: "Website" },
    ],
};

function dialog(choice: typeof CHOICE | null) {
    return mount(DeleteDialog, {
        props: {
            content: { title: "Delete this project?", line: "", sections: [], deleteAction: DELETE, choice } as never,
        },
        global: {
            stubs: { OpenedDialog: { template: "<div><slot /><slot name='actions' /></div>" }, PageActionButton: true },
        },
    });
}

it("sends where the records go that stay, the first choice until another is chosen", async () => {
    const view = dialog(CHOICE);
    const action = () => view.getComponent(PageActionButton).props("action");

    expect(action().href).toBe(DELETE.href);
    expect(action().data).toEqual({ destination: "none" });

    view.getComponent(CreationField).vm.$emit("update:modelValue", "01B");
    await view.vm.$nextTick();

    expect(action().data).toEqual({ destination: "01B" });
});

it("deletes at once when nothing stays", () => {
    const view = dialog(null);

    expect(view.findComponent(CreationField).exists()).toBe(false);
    expect(view.getComponent(PageActionButton).props("action").href).toBe(DELETE.href);
});
