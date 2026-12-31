// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { CreationFormData } from "@/generated/types/core";
import { translate } from "@shared/translate";

const posts: { url: string; sent: Record<string, string> }[] = [];
type DraftOptions = { onSuccess: (page: { props: Record<string, unknown> }) => void; onNetworkError: () => unknown };

const draftPosts: { url: string; data: Record<string, unknown>; options: DraftOptions }[] = [];
let refusal: Record<string, string> = {};
let sentLabels: Record<string, string> = {};

vi.mock("@inertiajs/vue3", async () => {
    const { reactive } = await import("vue");

    return {
        usePage: () => ({ props: {} }),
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
    dialog: { key: "notes.create", recordId: null, component: null },
    title: "New note",
    isDangerous: false,
    fields: [
        {
            name: "title",
            label: "Title",
            type: "text",
            placeholder: "Description",
            value: "",
            options: [],
            chosen: [],
            hint: "",
            parentName: null,
            component: null,
            enabledWhile: null,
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
            parentName: null,
            component: null,
            enabledWhile: null,
        },
    ],
    submit: "Create note",
    cancel: "Cancel",
    url: "/notes",
    draftUrl: "/drafts",
    description: null,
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

const waitingDraft = {
    id: "d1",
    dialog: { key: "notes.create", recordId: null, component: null },
    status: "waiting",
    values: {},
    refusal: null,
};

describe("CreationDialog", () => {
    it("draws the form's title, fields and labels from its data", () => {
        mount(CreationDialog, { attachTo: document.body, props: { open: true, form } });

        expect(document.body.querySelector('[role="dialog"]')?.textContent).toContain("New note");
        expect(document.body.querySelector('[data-creation-field="title"] input')?.getAttribute("placeholder")).toBe(
            "Description",
        );
        expect(document.body.querySelector('[data-creation-field="brief"] textarea')?.getAttribute("placeholder")).toBe(
            "Done looks like",
        );
        expect(buttonLabelled("Create note")).toBeDefined();
        expect(buttonLabelled("Cancel")).toBeDefined();
    });

    it("locks a switch until its card is chosen, then offers the red button of that card", async () => {
        const field = {
            placeholder: null,
            value: "keep",
            options: [],
            chosen: [],
            hint: null,
            parentName: null,
            component: null,
            enabledWhile: null,
        };
        const option = { parentValue: null, isUnavailable: false, icon: null, dialog: null };
        const uninstall: CreationFormData = {
            ...form,
            submit: "Uninstall",
            fields: [
                {
                    ...field,
                    name: "data",
                    label: "Its data",
                    type: "cards",
                    options: [
                        { ...option, value: "keep", label: "Keep its data", note: "They wait.", dangerSubmit: null },
                        {
                            ...option,
                            value: "delete",
                            label: "Delete its data",
                            note: "Gone.",
                            dangerSubmit: "Uninstall and delete",
                        },
                    ],
                },
                {
                    ...field,
                    name: "backup",
                    label: "Make a backup first",
                    type: "switch_line",
                    value: "1",
                    enabledWhile: { field: "data", value: "delete" },
                },
            ],
        };
        mount(CreationDialog, { attachTo: document.body, props: { open: true, form: uninstall } });
        const backup = document.body.querySelector("[data-switch-line]") as HTMLButtonElement;

        expect(backup.disabled).toBe(true);
        expect(buttonLabelled("Uninstall")).toBeDefined();

        document.body.querySelector<HTMLElement>('[data-option="delete"]')?.click();
        await flushPromises();

        expect(backup.disabled).toBe(false);
        expect(buttonLabelled("Uninstall and delete")).toBeDefined();
    });

    it("shows the label of a password that is the only field", () => {
        const field = { ...form.fields[0]!, name: "password", label: "Your password", type: "password" as const };

        mount(CreationDialog, { attachTo: document.body, props: { open: true, form: { ...form, fields: [field] } } });

        const label = document.body.querySelector("[data-creation-field='password'] label");

        expect(label?.textContent).toContain("Your password");
        expect(label?.closest(".sr-only")).toBeNull();
    });

    it("sends nothing while no card is chosen, and says so beside the cards", async () => {
        const option = { parentValue: null, isUnavailable: false, icon: null, dialog: null, dangerSubmit: null };
        const field = {
            name: "dataChoice",
            label: "Its data",
            type: "cards" as const,
            placeholder: null,
            value: "",
            options: [{ ...option, value: "keep", label: "Keep its data", note: "They wait." }],
            chosen: [],
            hint: null,
            parentName: null,
            component: null,
            enabledWhile: null,
        };
        mount(CreationDialog, { attachTo: document.body, props: { open: true, form: { ...form, fields: [field] } } });

        buttonLabelled("Create note").click();
        await flushPromises();

        expect(posts).toEqual([]);
        expect(document.body.querySelector("[data-creation-field='dataChoice']")?.textContent).toContain(
            translate("core.frontend.dialog.creation.choose_one"),
        );
    });

    it("says what to know before it is sent", () => {
        const description = "Every agent can open the files.";

        mount(CreationDialog, { attachTo: document.body, props: { open: true, form: { ...form, description } } });

        expect(document.body.querySelector('[role="dialog"]')?.textContent).toContain(description);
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

        const sentence = document.body.querySelector("[data-creation-sentence]") as HTMLInputElement;
        sentence.value = "Fix the socket by Friday";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled(translate("core.frontend.dialog.creation.draft")).click();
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

    it("offers the options of what the parent field has chosen, and gives way when they change", async () => {
        const blank = { placeholder: "", chosen: [], hint: "" };
        const drivers = [
            {
                value: "claude",
                label: "Claude",
                parentValue: null,
                note: null,
                isUnavailable: false,
                dangerSubmit: null,
                icon: null,
                dialog: null,
            },
            {
                value: "codex",
                label: "Codex",
                parentValue: null,
                note: null,
                isUnavailable: false,
                dangerSubmit: null,
                icon: null,
                dialog: null,
            },
        ];
        const models = [
            {
                value: "sonnet",
                label: "sonnet",
                parentValue: "claude",
                note: null,
                isUnavailable: false,
                dangerSubmit: null,
                icon: null,
                dialog: null,
            },
            {
                value: "luna",
                label: "luna",
                parentValue: "codex",
                note: null,
                isUnavailable: false,
                dangerSubmit: null,
                icon: null,
                dialog: null,
            },
            {
                value: "sol",
                label: "sol",
                parentValue: "codex",
                note: null,
                isUnavailable: false,
                dangerSubmit: null,
                icon: null,
                dialog: null,
            },
        ];
        const fields: CreationFormData["fields"] = [
            {
                ...blank,
                name: "driver",
                label: "Driver",
                type: "choice",
                value: "claude",
                options: drivers,
                parentName: null,
                component: null,
                enabledWhile: null,
            },
            {
                ...blank,
                name: "model",
                label: "Model",
                type: "choice",
                value: "sonnet",
                options: models,
                parentName: "driver",
                component: null,
                enabledWhile: null,
            },
        ];
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form: { ...form, fields } },
        });
        const [driver, model] = view.findAllComponents({ name: "Select" });

        expect(model!.props("options")).toEqual([models[0]]);

        driver!.vm.$emit("update:modelValue", "codex");
        await flushPromises();

        expect(model!.props("options")).toEqual([models[1], models[2]]);
        expect(model!.props("modelValue")).toBe("luna");
    });

    it("keeps a correction typed while the draft was pending and offers the draft's text instead", async () => {
        const view = mount(CreationDialog, {
            attachTo: document.body,
            props: { open: true, form, isDrafted: true, draft: null },
        });
        const sentence = document.body.querySelector("[data-creation-sentence]") as HTMLInputElement;

        sentence.value = "Fix the socket";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled(translate("core.frontend.dialog.creation.draft")).click();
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
        const sentence = document.body.querySelector("[data-creation-sentence]") as HTMLInputElement;

        sentence.value = "Fix the socket";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        buttonLabelled(translate("core.frontend.dialog.creation.draft")).click();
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
