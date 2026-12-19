// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { CreationFormData } from "@/generated/types/core";

const posts: { url: string; sent: Record<string, string> }[] = [];
type DraftOptions = { onSuccess: (page: { props: Record<string, unknown> }) => void; onNetworkError: () => unknown };

const draftPosts: { url: string; data: Record<string, unknown>; options: DraftOptions }[] = [];
let refusal: Record<string, string> = {};
let sentLabels: Record<string, string> = {};

vi.mock("@inertiajs/vue3", async () => {
    const { reactive } = await import("vue");

    return {
        Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
        useForm: (data: Record<string, unknown>) => {
            const form: Record<string, unknown> = {
                ...data,
                processing: false,
                errors: refusal,
                transform: (change: (sent: object) => { labels: Record<string, string> }) => {
                    sentLabels = change({}).labels;
                },
                post: (url: string, options: Partial<DraftOptions>) => {
                    if ("sentence" in data) {
                        draftPosts.push({ url, data, options: options as DraftOptions });

                        return;
                    }

                    posts.push({ url, sent: { title: form.title as string, brief: form.brief as string } });
                    if (Object.keys(refusal).length === 0) options.onSuccess?.({ props: {} });
                },
            };

            return reactive(form);
        },
    };
});

const { default: CreationDialog } = await import("@components/dialog/CreationDialog.vue");

const form: CreationFormData = {
    dialog: { key: "notes.create" },
    title: "New note",
    fields: [
        {
            name: "title",
            label: "Title",
            type: "text",
            placeholder: "What needs doing",
            value: "",
            options: [],
            chosen: [],
            hint: "",
            columns: [],
            entries: [],
            addLabel: "",
            parentName: null,
            component: null,
        },
        {
            name: "brief",
            label: "Brief",
            type: "multiline",
            placeholder: "Done looks like",
            value: "",
            options: [],
            chosen: [],
            hint: "",
            columns: [],
            entries: [],
            addLabel: "",
            parentName: null,
            component: null,
        },
    ],
    submit: "Create note",
    cancel: "Cancel",
    url: "/notes",
    draftUrl: "/drafts",
    draftingOff: null,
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

const waitingDraft = { id: "d1", dialog: { key: "notes.create" }, status: "waiting", values: {}, refusal: null };

describe("CreationDialog", () => {
    it("draws the form's title, fields and labels from its data", () => {
        mount(CreationDialog, { attachTo: document.body, props: { open: true, form } });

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
        const view = mount(CreationDialog, { attachTo: document.body, props: { open: true, form } });

        const title = document.body.querySelector('[data-creation-field="title"] input') as HTMLInputElement;
        title.value = "Fix the socket";
        title.dispatchEvent(new Event("input"));
        buttonLabelled("Create note").click();
        await flushPromises();

        expect(posts).toEqual([{ url: "/notes", sent: { title: "Fix the socket", brief: "" } }]);
        expect(sentLabels).toEqual({ title: "Title", brief: "Brief" });
        expect(view.emitted("close")).toHaveLength(1);
    });

    it("stays open and shows a refusal under its field", async () => {
        refusal = { title: "The title field is required." };
        const view = mount(CreationDialog, { attachTo: document.body, props: { open: true, form } });

        buttonLabelled("Create note").click();
        await flushPromises();

        expect(view.emitted("close")).toBeUndefined();
        expect(document.body.querySelector('[data-creation-field="title"]')?.textContent).toContain("required");
    });

    it("shows a refusal inside a value under the field its path names first", async () => {
        refusal = { "note.brief": "Too long.", "title.0.brief": "Taken." };
        mount(CreationDialog, { attachTo: document.body, props: { open: true, form } });
        await flushPromises();

        expect(document.body.querySelector('[data-creation-field="brief"]')?.textContent).toContain("Too long.");
        expect(document.body.querySelector('[data-creation-field="title"]')?.textContent).toContain("Taken.");
    });

    it("sends a sentence for an agent to draft and fills the fields from its answer", async () => {
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form, isDrafted: true, draft: null },
        });

        const sentence = document.body.querySelector("[data-creation-sentence] input") as HTMLInputElement;
        sentence.value = "Fix the socket by Friday";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled("Draft").click();
        await flushPromises();

        expect(draftPosts[0]?.url).toBe("/drafts");
        expect(draftPosts[0]?.data).toEqual({
            dialog: "notes.create",
            sentence: "Fix the socket by Friday",
            fields: [
                { name: "title", label: "Title" },
                { name: "brief", label: "Brief" },
            ],
        });

        draftPosts[0]?.options.onSuccess({ props: { dialogDraft: waitingDraft } });
        await view.setProps({ draft: { ...waitingDraft, status: "filled", values: { title: "Fix the socket" } } });
        buttonLabelled("Create note").click();
        await flushPromises();

        expect(posts).toEqual([{ url: "/notes", sent: { title: "Fix the socket", brief: "" } }]);
    });

    it("offers no draft when the form names no address for one", () => {
        mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form: { ...form, draftUrl: null }, isDrafted: true, draft: null },
        });

        expect(document.body.querySelector("[data-creation-draft]")).toBeNull();
        expect(document.body.querySelector("[data-creation-form]")).not.toBeNull();
    });

    it("shows drafting as off with its reason and link while no agent can draft", () => {
        const draftingOff = {
            text: "No account connected.",
            link: { label: "Connect an account", href: "/accounts", isCurrent: false },
        };

        mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form: { ...form, draftingOff }, isDrafted: true, draft: null },
        });

        const notice = document.body.querySelector("[data-creation-drafting-off]");

        expect(notice?.textContent).toContain(draftingOff.text);
        expect(notice?.querySelector("a")?.getAttribute("href")).toBe("/accounts");
        expect(document.body.querySelector<HTMLInputElement>("[data-creation-sentence] input")?.disabled).toBe(true);
    });

    it("offers the options of what the parent field has chosen, and gives way when they change", async () => {
        const blank = { placeholder: "", chosen: [], hint: "", columns: [], entries: [], addLabel: "" };
        const programs = [
            {
                value: "claude",
                label: "Claude",
                parentValue: null,
                note: null,
                isUnavailable: false,
                href: null,
                icon: null,
            },
            {
                value: "codex",
                label: "Codex",
                parentValue: null,
                note: null,
                isUnavailable: false,
                href: null,
                icon: null,
            },
        ];
        const models = [
            {
                value: "sonnet",
                label: "sonnet",
                parentValue: "claude",
                note: null,
                isUnavailable: false,
                href: null,
                icon: null,
            },
            {
                value: "luna",
                label: "luna",
                parentValue: "codex",
                note: null,
                isUnavailable: false,
                href: null,
                icon: null,
            },
            {
                value: "sol",
                label: "sol",
                parentValue: "codex",
                note: null,
                isUnavailable: false,
                href: null,
                icon: null,
            },
        ];
        const fields: CreationFormData["fields"] = [
            {
                ...blank,
                name: "program",
                label: "Program",
                type: "choice",
                value: "claude",
                options: programs,
                parentName: null,
                component: null,
            },
            {
                ...blank,
                name: "model",
                label: "Model",
                type: "choice",
                value: "sonnet",
                options: models,
                parentName: "program",
                component: null,
            },
        ];
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form: { ...form, fields } },
        });
        const [program, model] = view.findAllComponents({ name: "Select" });

        expect(model!.props("options")).toEqual([models[0]]);

        program!.vm.$emit("update:modelValue", "codex");
        await flushPromises();

        expect(model!.props("options")).toEqual([models[1], models[2]]);
        expect(model!.props("modelValue")).toBe("luna");
    });

    it("keeps a switch off and unusable while the switch it needs is off", async () => {
        const blank = {
            placeholder: null,
            component: null,
            chosen: [],
            hint: "",
            columns: [],
            entries: [],
            addLabel: "",
            options: [],
        };
        const fields: CreationFormData["fields"] = [
            { ...blank, name: "journal", label: "Journal subagents", type: "toggle", value: "1", parentName: null },
            { ...blank, name: "native", label: "Native subagents", type: "toggle", value: "1", parentName: "journal" },
        ];
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form: { ...form, fields } },
        });
        const [journal, native] = view.findAllComponents({ name: "Toggle" });

        expect(native!.props("disabled")).toBe(false);
        expect(native!.props("modelValue")).toBe(true);

        journal!.vm.$emit("update:modelValue", false);
        await flushPromises();

        expect(native!.props("disabled")).toBe(true);
        expect(native!.props("modelValue")).toBe(false);
    });

    it("keeps a correction typed while the draft was pending and offers the draft's text instead", async () => {
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form, isDrafted: true, draft: null },
        });
        const sentence = document.body.querySelector("[data-creation-sentence] input") as HTMLInputElement;

        sentence.value = "Fix the socket";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled("Draft").click();
        await flushPromises();
        draftPosts[0]?.options.onSuccess({ props: { dialogDraft: waitingDraft } });

        const title = document.body.querySelector("[data-creation-form] input") as HTMLInputElement;
        title.value = "My own title";
        title.dispatchEvent(new Event("input"));
        await view.setProps({ draft: { ...waitingDraft, status: "filled", values: { title: "Drafted title" } } });

        expect(title.value).toBe("My own title");
        expect(document.body.querySelector("[data-creation-draft-conflict]")).not.toBeNull();

        buttonLabelled("Use draft").click();
        await flushPromises();

        expect(title.value).toBe("Drafted title");
        expect(document.body.querySelector("[data-creation-draft-conflict]")).toBeNull();
    });

    it("takes only the answer of the draft it asked for and stops waiting when the request fails", async () => {
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form, isDrafted: true, draft: null },
        });
        const sentence = document.body.querySelector("[data-creation-sentence] input") as HTMLInputElement;

        sentence.value = "Fix the socket";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled("Draft").click();
        await flushPromises();
        draftPosts[0]?.options.onSuccess({ props: { dialogDraft: waitingDraft } });
        await view.setProps({
            draft: { ...waitingDraft, id: "other", status: "filled", values: { title: "Not mine" } },
        });

        const title = document.body.querySelector("[data-creation-form] input") as HTMLInputElement;
        expect(title.value).not.toBe("Not mine");

        document.body.querySelector<HTMLButtonElement>("[data-creation-draft-send]")?.click();
        expect(draftPosts).toHaveLength(1);

        expect(draftPosts[0]?.options.onNetworkError()).toBe(false);
        await flushPromises();
        document.body.querySelector<HTMLButtonElement>("[data-creation-draft-send]")?.click();

        expect(draftPosts).toHaveLength(2);
    });
});
