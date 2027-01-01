// @vitest-environment happy-dom
import { flushPromises, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { NewProfileData } from "@generated/types/profiles";
import { translate } from "@shared/translate";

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
        model: "opus",
        effort: "high",
        agent: {
            driver: "claude",
            drivers: [
                {
                    value: "claude",
                    label: "Claude Code",
                    mark: null,
                    models: [{ value: "opus", label: "Opus" }],
                    efforts: [effort],
                    defaultEffort: "high",
                    model: "opus",
                    effort: "high",
                },
                {
                    value: "codex",
                    label: "Codex",
                    mark: null,
                    models: [{ value: "gpt", label: "GPT" }],
                    efforts: [{ value: "medium", label: "Medium" }],
                    defaultEffort: "medium",
                    model: "gpt",
                    effort: "medium",
                },
            ],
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
        placeholders: [{ value: "agent.name", label: "Agent name" }],
        createHref: CREATE_HREF,
        name: "",
        description: "",
        brief: "",
        choices: [],
    } as unknown as NewProfileData;
}

let view: VueWrapper;

function nameField() {
    return view.get<HTMLInputElement>('[data-profile-text="name"] input');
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
        expect(view.find("[data-profile-error]").exists()).toBe(false);
    });

    it("refuses a blank name in place without sending it, until a name is typed", async () => {
        await create();

        expect(posts).toHaveLength(0);
        expect(view.get('[data-profile-text="name"]').text()).toContain(
            translate("profiles.frontend.new_profile.name_needed"),
        );
        expect(nameField().attributes("aria-invalid")).toBe("true");
        expect(document.activeElement).toBe(nameField().element);

        await nameField().setValue("Reviewer");
        await flushPromises();

        expect(view.get('[data-profile-text="name"]').text()).not.toContain(
            translate("profiles.frontend.new_profile.name_needed"),
        );
    });

    it("sends everything filled in at once and locks its fields meanwhile", async () => {
        await nameField().setValue("Reviewer");
        await pick("[data-new-profile-placeholders]", "agent.name");
        await view.get('[data-profile-text="description"] input').setValue("Reviews changes.");
        await view.get('[data-new-profile-access] [role="switch"]').trigger("click");

        expect(posts).toHaveLength(0);

        await create();

        expect(posts[0]!.url).toBe(CREATE_HREF);
        expect(posts[0]!.data).toMatchObject({
            name: "Reviewer",
            description: "Reviews changes.",
            brief: "{{ agent.name }}",
            driver: "claude",
            model: "opus",
            access: { onlyReads: true },
        });
        expect(view.text()).toContain("16 of 100");
        expect(view.get("[data-new-profile]").attributes("disabled")).toBeDefined();
        expect(view.get("[data-new-profile-create]").text()).toBe("Creating");
    });

    it("starts on the choice of the driver that is preferred", async () => {
        await view.get('[data-driver="codex"] input[type="radio"]').setValue(true);
        await flushPromises();
        await nameField().setValue("Reviewer");
        await create();

        expect(posts[0]!.data).toMatchObject({ driver: "codex", model: "gpt", effort: "medium" });
    });

    it("shows a refusal of the server under its own field and unlocks", async () => {
        await nameField().setValue("Reviewer");
        await create();
        posts[0]!.fail({ brief: "Write a brief." });
        await flushPromises();

        expect(view.get('[data-profile-text="brief"]').text()).toContain("Write a brief.");
        expect(view.get("[data-new-profile]").attributes("disabled")).toBeUndefined();
    });
});
