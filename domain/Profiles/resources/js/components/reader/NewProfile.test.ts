// @vitest-environment happy-dom
import { flushPromises, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { NewProfileData } from "@generated/types/profiles";

type Visit = { onError: (errors: Record<string, string>) => void };

const posts: { url: string; data: Record<string, unknown>; fail: (errors: Record<string, string>) => void }[] = [];

vi.mock("@inertiajs/vue3", async () => {
    const { defineComponent, h, reactive } = await import("vue");

    return {
        Link: defineComponent({
            props: ["href"],
            setup:
                (props, { slots }) =>
                () =>
                    h("a", { href: props.href }, slots.default?.()),
        }),
        router: { post: vi.fn(), on: () => () => undefined },
        usePage: () => ({ props: { shell }, url: "/profiles/new" }),
        useForm: (start: Record<string, unknown>) => {
            const form = reactive({
                ...start,
                errors: {} as Record<string, string>,
                processing: false,
                clearErrors: () => (form.errors = {}),
                setError: (field: string | Record<string, string>, text?: string) => {
                    form.errors = typeof field === "string" ? { ...form.errors, [field]: text ?? "" } : field;
                },
                post: (url: string, visit: Visit) => {
                    form.processing = true;
                    const data = JSON.parse(JSON.stringify(form)) as Record<string, unknown>;
                    const fail = (errors: Record<string, string>): void => {
                        form.processing = false;
                        form.errors = errors;
                        visit.onError(errors);
                    };

                    posts.push({ url, data, fail });
                },
            }) as Record<string, any>;

            return form;
        },
    };
});

const { default: NewProfile } = await import("./NewProfile.vue");

const CREATE_HREF = "/profiles";

function newProfile(): NewProfileData {
    const effort = { value: "high", label: "High" };

    return {
        meta: "Profile 5",
        agent: {
            driver: "claude",
            model: "opus",
            effort: "high",
            drivers: [
                {
                    value: "claude",
                    label: "Claude Code",
                    models: [{ value: "opus", label: "Opus" }],
                    efforts: [effort],
                    defaultEffort: "high",
                },
                {
                    value: "codex",
                    label: "Codex",
                    models: [{ value: "gpt", label: "GPT" }],
                    efforts: [{ value: "medium", label: "Medium" }],
                    defaultEffort: "medium",
                },
            ],
        },
        image: {
            value: "",
            options: [
                { value: "image-1", label: "Web tools", line: null, state: { label: "Ready", tone: "ok" } },
                { value: "", label: "Base image", line: "No toolkits", state: null },
            ],
            imagesHref: "/toolkits/images",
        },
        access: {
            tools: [],
            journalTools: [],
            folders: [],
            canStartAgents: false,
            canStartNativeAgents: false,
            grants: {},
            addresses: [],
            canOpenAddresses: false,
            onlyReads: false,
        },
        choices: { tools: [{ value: "shell", label: "Shell" }], journalTools: [], grants: [] },
        placeholders: [{ value: "agent.name", label: "Agent name" }],
        createHref: CREATE_HREF,
    } as unknown as NewProfileData;
}

let view: VueWrapper;

function nameField() {
    return view.get<HTMLTextAreaElement>("[data-new-profile-name]");
}

async function create(): Promise<void> {
    await view.get("[data-new-profile-create]").trigger("click");
    await flushPromises();
}

async function pick(trigger: string, value: string): Promise<void> {
    const area = view.get(trigger);
    const button = area.element.tagName === "BUTTON" ? area : area.get("button");

    await button.trigger("click");
    await flushPromises();
    document.querySelector<HTMLElement>(`[data-profile-option="${value}"]`)!.click();
    await flushPromises();
}

describe("the page of a new profile", () => {
    beforeEach(() => {
        posts.length = 0;
        view = mount(NewProfile, { props: { newProfile: newProfile() }, attachTo: document.body });
    });

    afterEach(() => view.unmount());

    it("starts empty, with the cursor in the name", () => {
        expect(nameField().element.value).toBe("");
        expect(document.activeElement).toBe(nameField().element);
        expect(view.text()).toContain("Profile 5");
        expect(view.find("[data-profile-error]").exists()).toBe(false);
    });

    it("refuses a blank name in place without sending it, until a name is typed", async () => {
        await create();

        expect(posts).toHaveLength(0);
        expect(view.get("[data-profile-error]").text()).toBe("Name needed");
        expect(nameField().attributes("aria-invalid")).toBe("true");
        expect(document.activeElement).toBe(nameField().element);

        await nameField().setValue("Reviewer");
        await flushPromises();

        expect(view.find("[data-profile-error]").exists()).toBe(false);
    });

    it("sends everything filled in at once and locks its fields meanwhile", async () => {
        await nameField().setValue("Reviewer");
        await pick("[data-new-profile-placeholders]", "agent.name");
        await pick("[data-profile-image]", "image-1");

        expect(posts).toHaveLength(0);

        await create();

        expect(posts[0]!.url).toBe(CREATE_HREF);
        expect(posts[0]!.data).toMatchObject({
            name: "Reviewer",
            brief: "{{ agent.name }}",
            driver: "claude",
            model: "opus",
            toolkitImageId: "image-1",
            requirements: [],
        });
        expect(view.get("[data-new-profile]").attributes("disabled")).toBeDefined();
        expect(view.get("[data-new-profile-create]").text()).toBe("Creating");
    });

    it("brings the first model and usual effort of another driver", async () => {
        await view.get('[data-profile-pick="driver"] button').trigger("click");
        await flushPromises();
        [...document.querySelectorAll<HTMLElement>("[role^=menuitem]")]
            .find((item) => item.textContent?.trim() === "Codex")!
            .click();
        await flushPromises();
        await nameField().setValue("Reviewer");
        await create();

        expect(posts[0]!.data).toMatchObject({ driver: "codex", model: "gpt", effort: "medium" });
    });

    it("shows a refusal of the server under its own field and unlocks", async () => {
        await nameField().setValue("Reviewer");
        await create();
        posts[0]!.fail({ toolkitImageId: "The image is gone." });
        await flushPromises();

        expect(view.get("[data-profile-image] [data-profile-error]").text()).toBe("The image is gone.");
        expect(view.findAll("[data-profile-error]")).toHaveLength(1);
        expect(view.get("[data-new-profile]").attributes("disabled")).toBeUndefined();
    });
});
