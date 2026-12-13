// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { expect, it, vi } from "vitest";

const page = reactive<{ props: Record<string, unknown> }>({ props: {} });
const reload = vi.fn((options: { onSuccess?: () => void; onFinish?: () => void }) => {
    page.props.folderListing = { path: "/srv", folders: ["/srv/work"], failure: null };
    options.onSuccess?.();
    options.onFinish?.();
});

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router: { reload } }));

const { default: FolderField } = await import("@components/form/FolderField.vue");

it("reads the machine's folders a folder at a time and fills the field with the chosen one", async () => {
    const view = mount(FolderField, {
        props: { label: "Folder on the server", modelValue: "" },
        attachTo: document.body,
    });

    await view.get("[data-folder-choose]").trigger("click");

    expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["folderListing"] }));

    view.findComponent({ name: "PathPickerDialog" }).vm.$emit("select", "/srv/work");
    await view.vm.$nextTick();

    expect(view.emitted("update:modelValue")?.at(-1)).toEqual(["/srv/work"]);

    view.unmount();
});

it("shows why the machine could not show its folders", async () => {
    reload.mockImplementationOnce((options: { onSuccess?: () => void }) => {
        page.props.folderListing = { path: "/srv", folders: [], failure: "The folders cannot be read" };
        options.onSuccess?.();
    });

    const view = mount(FolderField, { props: { label: "Folder on the server", modelValue: "" } });

    await view.get("[data-folder-choose]").trigger("click");

    expect(view.text()).toContain("The folders cannot be read");
});
