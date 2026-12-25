// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";
import type { TagDialogData } from "@generated/types/tags";

const posted: { href: string; values: object }[] = [];

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useForm: (values: Record<string, unknown>) => {
        const form = reactive({
            ...values,
            errors: {},
            processing: false,
            post: (href: string) => posted.push({ href, values: { ...("name" in form ? { name: form.name } : {}) } }),
        });

        return form;
    },
}));

vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ close: () => undefined }) }));

vi.mock("@components/dialog/OpenedDialog.vue", () => ({
    default: defineComponent({
        props: ["title"],
        setup:
            (props, { slots }) =>
            () =>
                h("div", [h("h1", props.title), slots.default?.(), slots.actions?.()]),
    }),
}));

const { default: RenameTagDialog } = await import("./RenameTagDialog.vue");

const content: TagDialogData = {
    title: "Rename tag",
    name: "parcels",
    count: 4,
    renameHref: "/rename",
    choices: [
        { id: "delivery", name: "delivery", key: "delivery", count: 14, joinedCount: 18, joinHref: "/join/delivery" },
    ],
};

let view: VueWrapper;

beforeEach(() => {
    posted.length = 0;
    view = mount(RenameTagDialog, { props: { content } });
});

afterEach(() => view.unmount());

describe("the dialog that renames a tag", () => {
    it("sends a name no other tag has", async () => {
        await view.get("[data-tag-name]").setValue("boxes");
        await view.get("form").trigger("submit");

        expect(posted).toEqual([{ href: "/rename", values: { name: "boxes" } }]);
    });

    it("goes on to the join when another tag has the name in any spelling, and comes back", async () => {
        await view.get("[data-tag-name]").setValue("De-livery");
        await view.get("form").trigger("submit");

        expect(posted).toEqual([]);
        expect(view.get("[data-join-facts]").text()).toContain("18 records");

        await view.get("[data-join-tags]").trigger("click");

        expect(posted[0]?.href).toBe("/join/delivery");

        await view.findAll("button")[0]?.trigger("click");

        expect(view.get<HTMLInputElement>("[data-tag-name]").element.value).toBe("De-livery");
    });
});
