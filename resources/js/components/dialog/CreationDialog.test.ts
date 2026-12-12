// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { CreationFormData } from "@/generated/types/core";

const posts: { url: string; sent: Record<string, string> }[] = [];
const draftPosts: { url: string; data: Record<string, unknown> }[] = [];
let refusal: Record<string, string> = {};

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (url: string, data: Record<string, unknown>) => draftPosts.push({ url, data }) },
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
    dialog: "notes.create",
    title: "New note",
    fields: [
        { name: "title", label: "Title", type: "text", placeholder: "What needs doing", value: "", options: [], chosen: [], hint: "", columns: [], entries: [], addLabel: "" },
        { name: "brief", label: "Brief", type: "multiline", placeholder: "Done looks like", value: "", options: [], chosen: [], hint: "", columns: [], entries: [], addLabel: "" },
    ],
    submit: "Create note",
    cancel: "Cancel",
    url: "/notes",
};

afterEach(() => {
    document.body.innerHTML = "";
    posts.length = 0;
    draftPosts.length = 0;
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

        expect(document.body.querySelector('[role="dialog"]')?.textContent).toContain("New note");
        expect(document.body.querySelector('[data-creation-field="title"] input')?.getAttribute("placeholder")).toBe(
            "What needs doing",
        );
        expect(document.body.querySelector('[data-creation-field="brief"] textarea')?.getAttribute("placeholder")).toBe(
            "Done looks like",
        );
        expect(buttonLabelled("Create note")).toBeDefined();
        expect(buttonLabelled("Cancel")).toBeDefined();
    });

    it("posts what was typed to the form's address and closes when accepted", async () => {
        const view = mount(CreationDialog, { attachTo: document.body, props: { form } });

        const title = document.body.querySelector('[data-creation-field="title"] input') as HTMLInputElement;
        title.value = "Fix the socket";
        title.dispatchEvent(new Event("input"));
        buttonLabelled("Create note").click();
        await flushPromises();

        expect(posts).toEqual([{ url: "/notes", sent: { title: "Fix the socket", brief: "" } }]);
        expect(view.emitted("close")).toHaveLength(1);
    });

    it("stays open and shows a refusal under its field", async () => {
        refusal = { title: "The title field is required." };
        const view = mount(CreationDialog, { attachTo: document.body, props: { form } });

        buttonLabelled("Create note").click();
        await flushPromises();

        expect(view.emitted("close")).toBeUndefined();
        expect(document.body.querySelector('[data-creation-field="title"]')?.textContent).toContain("required");
    });

    it("sends a sentence for an agent to draft and fills the fields from its answer", async () => {
        const view = mount(CreationDialog, { attachTo: document.body, props: { form, isDrafted: true, draft: null } });

        const sentence = document.body.querySelector("[data-creation-sentence] input") as HTMLInputElement;
        sentence.value = "Fix the socket by Friday";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled("Draft").click();
        await flushPromises();

        expect(draftPosts[0]?.data).toEqual({
            dialog: "notes.create",
            sentence: "Fix the socket by Friday",
            fields: [
                { name: "title", label: "Title" },
                { name: "brief", label: "Brief" },
            ],
        });

        await view.setProps({
            draft: {
                id: "d1",
                dialog: "notes.create",
                status: "filled",
                values: { title: "Fix the socket" },
                refusal: null,
            },
        });
        buttonLabelled("Create note").click();
        await flushPromises();

        expect(posts).toEqual([{ url: "/notes", sent: { title: "Fix the socket", brief: "" } }]);
    });
});
