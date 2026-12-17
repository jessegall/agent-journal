// @vitest-environment happy-dom
import { shallowMount, type VueWrapper } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { NewChatFormData } from "@generated/types/chat";

const posts: Record<string, unknown>[] = [];
const forms: { errors: Record<string, string> }[] = [];

const visits: { url: string; data: Record<string, unknown> }[] = [];
const deletes: string[] = [];
const opened: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: {
        post: (url: string, data: Record<string, unknown>) => visits.push({ url, data }),
        delete: (url: string) => deletes.push(url),
        visit: (url: string) => opened.push(url),
    },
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
    noProjectLine: "Start without project files",
    projects: [],
    defaultProject: null,
    agentLabel: "Agent",
    accounts: [
        { id: "a1", label: "Work", models: ["opus", "sonnet"], efforts: ["low", "high"], defaultEffort: "high" },
    ],
    modelLabel: "Model",
    effortLabel: "Effort",
    noAccountText: "Add an account first.",
    addAccountLabel: "Add an account",
    addAccountLine: "Sign in to another driver",
    addAccountHref: "/accounts",
    startLabel: "Start chat",
    startCommandLine: "Run this in a terminal to start the chat there:",
    localStarts: [],
    folderLabel: "Workspace",
    folderOptions: [
        {
            value: "project-folder",
            label: "Project folder",
            note: "Work directly in the project's files",
            icon: "folder",
        },
        { value: "separate-copy", label: "Separate copy", note: "Work in a copy on its own branch", icon: "copy" },
    ],
    busyFolderNote: "Another agent is working here",
    copyUnavailableNote: "Only for a project with Git",
    url: "/chats",
} as unknown as NewChatFormData;

const GIT_LINE = "Git · jessegall/workflows";

function projectChoice(value: string, isFolderOffered: boolean, isCopyOffered: boolean) {
    return {
        option: { value, label: value, note: GIT_LINE, icon: "branch", isUnavailable: false, href: null },
        startCommand: null,
        isFolderOffered,
        isCopyOffered,
    };
}

function optionsOf(view: VueWrapper, selector: string): unknown {
    return (view.getComponent(selector) as unknown as { props: (name: string) => unknown }).props("options");
}

function workspaceOptions(view: VueWrapper): { value: string; disabled: boolean; note: string }[] {
    return optionsOf(view, "[data-new-chat-folder]") as {
        value: string;
        disabled: boolean;
        note: string;
    }[];
}

function page(changes: Partial<NewChatFormData> = {}) {
    const props = { title: "New chat", form: { ...form, ...changes } };

    return shallowMount(New, { props, global: { renderStubDefaultSlot: true } });
}

beforeEach(() => {
    posts.splice(0);
    visits.splice(0);
    deletes.splice(0);
    opened.splice(0);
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

it("offers No project first with its line, then the projects with their source", () => {
    const projects = [projectChoice("workflows", true, true)] as unknown as NewChatFormData["projects"];
    const options = optionsOf(page({ projects }), "[data-new-chat-project]") as {
        value: string;
        note: string;
        icon: string;
    }[];

    expect(options.map((option) => option.value)).toEqual(["", "workflows"]);
    expect(options[0].note).toBe(form.noProjectLine);
    expect(options[1]).toMatchObject({ note: GIT_LINE, icon: "branch" });
});

it("turns the project folder off with its reason and starts in a separate copy where another agent works", async () => {
    const projects = [projectChoice("busy", false, true)] as unknown as NewChatFormData["projects"];
    const view = page({ projects, defaultProject: "busy" });
    const options = workspaceOptions(view);

    expect(options[0]).toMatchObject({ disabled: true, note: form.busyFolderNote });
    expect(options[1].disabled).toBe(false);

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ project: "busy", folder: "separate-copy" });
});

it("turns the separate copy off with its reason for a project without Git", async () => {
    const projects = [projectChoice("plain", true, false)] as unknown as NewChatFormData["projects"];
    const view = page({ projects, defaultProject: "plain" });

    expect(workspaceOptions(view)[1]).toMatchObject({ disabled: true, note: form.copyUnavailableNote });

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ folder: "project-folder" });
});

it("shows the command that starts the chat for a project on the user's machine, in place of Start chat", () => {
    const local = { ...projectChoice("p7", true, false), startCommand: "cd '/Users/someone/site' && journal" };
    const view = page({ projects: [local], defaultProject: "p7" } as Partial<NewChatFormData>);

    expect(view.get("[data-new-chat-start-command]").text()).toContain(form.startCommandLine);
    expect(view.find("[data-new-chat-start]").exists()).toBe(false);
    expect(view.get("[data-new-chat-row='folder']").attributes("style")).toContain("display: none");
});

function localStart(command: string | null) {
    return {
        option: {
            value: "local-start",
            parentValue: null,
            label: "Start chat for local project",
            note: null,
            icon: "laptop" as const,
            isUnavailable: false,
            href: null,
        },
        startLabel: "Start",
        createHref: "/setup/local",
        command,
        expiresAt: command ? "2026-12-17T05:00:00+00:00" : null,
        connectingTitle: "Connecting a local project",
        commandLine: "Run this in your project's folder.",
        waitingLabel: "Waiting",
        expiresLabel: "Expires at",
        copyLabel: "Copy",
        copiedLabel: "Copied",
        cancelLabel: "Cancel",
        cancelHref: "/setup/local",
        project: null,
    };
}

it("offers Start for a local project, hides the name, profile and agent, and makes the project on Start", async () => {
    const view = page({ localStarts: [localStart(null)] } as unknown as Partial<NewChatFormData>);

    (view.getComponent("[data-new-chat-project]") as VueWrapper).vm.$emit("update:modelValue", "local-start");
    await view.vm.$nextTick();

    expect(view.get("[data-new-chat-row='name']").attributes("style")).toContain("display: none");
    expect(view.get("[data-new-chat-row='profile']").attributes("style")).toContain("display: none");
    expect(view.get("[data-new-chat-start]").text()).toBe("Start");
    expect(visits).toHaveLength(0);

    await view.get("form").trigger("submit");

    expect(visits[0]).toMatchObject({ url: "/setup/local", data: { startsChat: true } });
});

it("shows only the command while it connects, keeps waiting once the command was used, and opens the started chat", async () => {
    const view = page({ localStarts: [localStart("curl x | sh")] } as unknown as Partial<NewChatFormData>);

    expect(view.get("form").attributes("style")).toContain("display: none");
    expect(view.find("local-project-connecting-stub").exists()).toBe(true);

    await view.setProps({ form: { ...form, localStarts: [localStart(null)] } });

    expect(view.find("local-project-connecting-stub").exists()).toBe(true);

    await view.setProps({ form: { ...form, localStarts: [localStart(null)], startedChatHref: "/chats/1" } });

    expect(opened).toEqual(["/chats/1"]);
});

it("withdraws the project on Cancel and opens no chat after it", async () => {
    const view = page({ localStarts: [localStart("curl x | sh")] } as unknown as Partial<NewChatFormData>);

    (view.getComponent({ name: "LocalProjectConnecting" }) as VueWrapper).vm.$emit("cancel");

    expect(deletes).toEqual(["/setup/local"]);

    await view.setProps({ form: { ...form, localStarts: [localStart(null)], startedChatHref: "/chats/1" } });

    expect(opened).toEqual([]);
});
