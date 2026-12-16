// @vitest-environment happy-dom
import { shallowMount, type VueWrapper } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { NewChatFormData } from "@generated/types/chat";

const posts: Record<string, unknown>[] = [];
const forms: { errors: Record<string, string> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, unknown>) => {
        const form = reactive({
            ...data,
            errors: {},
            processing: false,
            transform: (change: (values: Record<string, unknown>) => Record<string, unknown>) => ({
                post: () => posts.push(change({ ...form })),
            }),
        });

        forms.push(form);

        return form;
    },
}));

const { default: New } = await import("./New.vue");

const form = {
    title: "New chat",
    nameLabel: "Name",
    namePlaceholder: "New chat",
    profileLabel: "Profile",
    noProfileLabel: "No profile",
    profiles: [
        { value: "p1", label: "Coordinator", program: "claude", model: "opus", effort: "high" },
        { value: "p2", label: "Reviewer", program: "claude", model: "sonnet", effort: "low" },
    ],
    defaultProfile: "p1",
    projectLabel: "Project",
    noProjectLabel: "No project",
    projects: [],
    defaultProject: null,
    agentLabel: "Agent",
    accounts: [{ id: "a1", label: "Work", models: ["opus", "sonnet"], efforts: ["high", "low"] }],
    modelLabel: "Model",
    effortLabel: "Effort",
    noAccountText: "Add an account first.",
    addAccountLabel: "Add an account",
    addAccountHref: "/accounts",
    startLabel: "Start chat",
    folderLabel: "Folder",
    folderOptions: [],
    busyProjects: [],
    busyFolderNote: "Another agent is using this folder, so this agent gets its own copy.",
    url: "/chats",
} as unknown as NewChatFormData;

function page(changes: Partial<NewChatFormData> = {}) {
    const props = { title: "New chat", form: { ...form, ...changes } };

    return shallowMount(New, { props, global: { renderStubDefaultSlot: true } });
}

beforeEach(() => {
    posts.splice(0);
    forms.splice(0);
});

it("starts the chat on the profile it offers first", async () => {
    await page().get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "p1", label: "New chat" });
});

it("starts on the model and effort of the profile chosen from the start", async () => {
    await page({ defaultProfile: "p2" }).get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "p2", model: "sonnet", effort: "low" });
});

it("starts in the project the page was opened for", async () => {
    await page({ defaultProject: "p9" }).get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ project: "p9" });
});

it("sends the chosen profile with the model and effort it names", async () => {
    const view = page();
    (view.getComponent("[data-new-chat-profile]") as VueWrapper).vm.$emit("update:modelValue", "p2");

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "p2", model: "sonnet", effort: "low" });
});

it("starts a chat without a profile", async () => {
    const view = page();
    (view.getComponent("[data-new-chat-profile]") as VueWrapper).vm.$emit("update:modelValue", "");

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "" });
});

it("shows a refusal under the form, and nothing after a good try", async () => {
    const view = page();

    expect(view.find("[data-new-chat-refusal]").exists()).toBe(false);

    forms[0].errors = { account: "Choose an account." };
    await view.vm.$nextTick();

    expect(view.get("[data-new-chat-refusal]").text()).toContain("Choose an account.");

    forms[0].errors = {};
    await view.vm.$nextTick();

    expect(view.find("[data-new-chat-refusal]").exists()).toBe(false);
});
