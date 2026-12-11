// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { CreationFormData } from "@/generated/types/core";

const posts: { url: string; sent: Record<string, string> }[] = [];
let refusal: Record<string, string> = {};

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => {
        const form: Record<string, unknown> = {
            ...data,
            processing: false,
            errors: refusal,
            post: (url: string, options: { onSuccess?: () => void }) => {
                posts.push({ url, sent: { title: form.title as string, brief: form.brief as string } });
                if (Object.keys(refusal).length === 0) options.onSuccess?.();
            },
        };

        return form;
    },
}));

const { default: CreationDialog } = await import("@components/dialog/CreationDialog.vue");

const form: CreationFormData = {
    dialog: "tasks.create",
    title: "New task",
    fields: [
        { name: "title", label: "Title", type: "text", placeholder: "What needs doing", options: [] },
        { name: "brief", label: "Brief", type: "multiline", placeholder: "Done looks like", options: [] },
    ],
    submit: "Create task",
    cancel: "Cancel",
    url: "/tasks",
};

afterEach(() => {
    document.body.innerHTML = "";
    posts.length = 0;
    refusal = {};
});

function buttonLabelled(label: string): HTMLButtonElement {
    return [...document.body.querySelectorAll("button")].find(
        (button) => button.textContent?.trim() === label,
    ) as HTMLButtonElement;
}

describe("CreationDialog", () => {
    it("draws the form's title, fields and labels from its data", () => {
        mount(CreationDialog, { attachTo: document.body, props: { form } });

        expect(document.body.querySelector('[role="dialog"]')?.textContent).toContain("New task");
        expect(document.body.querySelector('[data-creation-field="title"] input')?.getAttribute("placeholder")).toBe(
            "What needs doing",
        );
        expect(document.body.querySelector('[data-creation-field="brief"] textarea')?.getAttribute("placeholder")).toBe(
            "Done looks like",
        );
        expect(buttonLabelled("Create task")).toBeDefined();
        expect(buttonLabelled("Cancel")).toBeDefined();
    });

    it("posts what was typed to the form's address and closes when accepted", async () => {
        const view = mount(CreationDialog, { attachTo: document.body, props: { form } });

        const title = document.body.querySelector('[data-creation-field="title"] input') as HTMLInputElement;
        title.value = "Fix the socket";
        title.dispatchEvent(new Event("input"));
        buttonLabelled("Create task").click();
        await flushPromises();

        expect(posts).toEqual([{ url: "/tasks", sent: { title: "Fix the socket", brief: "" } }]);
        expect(view.emitted("close")).toHaveLength(1);
    });

    it("stays open and shows a refusal under its field", async () => {
        refusal = { title: "The title field is required." };
        const view = mount(CreationDialog, { attachTo: document.body, props: { form } });

        buttonLabelled("Create task").click();
        await flushPromises();

        expect(view.emitted("close")).toBeUndefined();
        expect(document.body.querySelector('[data-creation-field="title"]')?.textContent).toContain("required");
    });
});
