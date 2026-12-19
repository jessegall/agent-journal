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
        visit: (url: string) => opened.push(url),
    },
    useForm: (data: Record<string, unknown>) => {
        const form = reactive({
            ...data,
            errors: {},
            processing: false,
            transform: (change: (values: Record<string, unknown>) => Record<string, unknown>) => ({
                post: (url: string) => {
                    const sent = change({ ...form });

                    visits.push({ url, data: sent });
                    posts.push(sent);
                },
            }),
            delete: (url: string) => deletes.push(url),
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
    moreWaysLabel: "Other ways",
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
    isConnecting: false,
    connectingHref: "/chats/new?connecting=1",
    folderLabel: "Workspace",
    url: "/chats",
    chatNames: [
        { project: null, name: "New chat 2", note: "You already have a chat named New chat." },
        { project: "workflows", name: "workflows", note: null },
    ],
} as unknown as NewChatFormData;

const GIT_LINE = "Git · jessegall/workflows";

function folderChoice(value: string, isOffered: boolean, offReason: string) {
    return { value, label: value, note: isOffered ? "Work here" : offReason, isUnavailable: !isOffered };
}

function projectChoice(value: string, isFolderOffered: boolean, isCopyOffered: boolean) {
    return {
        option: { value, label: value, note: GIT_LINE, icon: "branch", isUnavailable: false, href: null },
        startCommand: null,
        folders: [
            folderChoice("project-folder", isFolderOffered, "Another agent is working here"),
            folderChoice("separate-copy", isCopyOffered, "Only for a project with Git"),
        ],
    };
}

function workspaceItems(view: VueWrapper): { value: string; disabled: boolean; hint: string }[] {
    const control = view.getComponent("[data-new-chat-folder]") as unknown as { props: (name: string) => unknown };

    return control.props("items") as { value: string; disabled: boolean; hint: string }[];
}

async function choose(view: VueWrapper, project: string): Promise<void> {
    (view.getComponent({ name: "NewChatProjects" }) as VueWrapper).vm.$emit("choose", project);
    await view.vm.$nextTick();
}

function propOf(view: VueWrapper, selector: string | { name: string }, name: string): unknown {
    const part = view.getComponent(selector as string) as unknown as { props: (name: string) => unknown };

    return part.props(name);
}

function nameOf(view: VueWrapper): unknown {
    return propOf(view, "[data-new-chat-title]", "modelValue");
}

function page(changes: Partial<NewChatFormData> = {}) {
    const props = { title: "New chat", hasTopBar: true, dialogValues: ["project"], form: { ...form, ...changes } };

    return shallowMount(New, {
        props,
        global: {
            renderStubDefaultSlot: true,
            stubs: { NewChatFolder: false, NewChatSettings: false, NewChatStart: false, NewChatWays: false },
        },
    });
}

beforeEach(() => {
    posts.splice(0);
    visits.splice(0);
    deletes.splice(0);
    opened.splice(0);
    forms.splice(0);
});

it("asks only for the project until one is chosen, with the other ways beside it", async () => {
    const way = {
        ...projectChoice("github", true, true),
        option: { value: "github", label: "Connect a GitHub repository", href: "/projects/add/github" },
    };
    const view = page({ projects: [way] } as unknown as Partial<NewChatFormData>);

    expect(view.find("[data-new-chat-item='name']").exists()).toBe(false);
    expect(view.find("[data-new-chat-start]").exists()).toBe(false);
    expect(view.get("[data-new-chat-way]").attributes("href")).toBe("/projects/add/github");

    await choose(view, "");

    expect(view.find("[data-new-chat-ways]").exists()).toBe(false);
    expect(view.find("[data-new-chat-start]").exists()).toBe(true);
    expect(view.get("[data-new-chat-item='profile']").find("[data-new-chat-title]").exists()).toBe(true);
});

it("names the chat after the chosen project, numbered with its note when taken, and keeps a name you typed", async () => {
    const projects = [projectChoice("workflows", true, true)] as unknown as NewChatFormData["projects"];
    const view = page({ projects });

    await choose(view, "");

    expect(nameOf(view)).toBe("New chat 2");
    expect(view.get("[data-new-chat-name-note]").text()).toBe("You already have a chat named New chat.");

    await choose(view, "workflows");

    expect(nameOf(view)).toBe("workflows");
    expect(view.find("[data-new-chat-name-note]").exists()).toBe(false);

    (view.getComponent("[data-new-chat-title]") as VueWrapper).vm.$emit("update:modelValue", "Mine");
    await choose(view, "");

    expect(nameOf(view)).toBe("Mine");
});

it("starts the chat on the profile it offers first", async () => {
    const view = page();
    await choose(view, "");
    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "p1", label: "New chat 2", project: "" });
});

it("starts on the model and effort of the profile chosen from the start", async () => {
    const view = page({ defaultProfile: "p2" });
    await choose(view, "");
    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "p2", model: "sonnet", effort: "low" });
});

it("starts in the project the page was opened for", async () => {
    await page({ defaultProject: "p9" }).get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ project: "p9" });
});

it("sends the chosen profile with the model and effort it names", async () => {
    const view = page();
    await choose(view, "");
    (view.getComponent("[data-new-chat-profile]") as VueWrapper).vm.$emit("update:modelValue", "p2");

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "p2", model: "sonnet", effort: "low" });
});

it("starts a chat without a profile", async () => {
    const view = page();
    await choose(view, "");
    (view.getComponent("[data-new-chat-profile]") as VueWrapper).vm.$emit("update:modelValue", "");

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ profile: "" });
});

it("shows a refusal under the form, and nothing after a good try", async () => {
    const view = page();
    await choose(view, "");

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
    const items = propOf(page({ projects }), { name: "NewChatProjects" }, "items") as {
        value: string;
        line: string;
        icon: string;
    }[];

    expect(items.map((item) => item.value)).toEqual(["", "workflows"]);
    expect(items[0].line).toBe(form.noProjectLine);
    expect(items[1]).toMatchObject({ line: GIT_LINE, icon: "branch" });
});

it("turns the project folder off with its reason and starts in a separate copy where another agent works", async () => {
    const projects = [projectChoice("busy", false, true)] as unknown as NewChatFormData["projects"];
    const view = page({ projects, defaultProject: "busy" });
    const items = workspaceItems(view);

    expect(items[0]).toMatchObject({ disabled: true, hint: "Another agent is working here" });
    expect(items[1].disabled).toBe(false);

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ project: "busy", folder: "separate-copy" });
});

it("turns the separate copy off with its reason for a project without Git", async () => {
    const projects = [projectChoice("plain", true, false)] as unknown as NewChatFormData["projects"];
    const view = page({ projects, defaultProject: "plain" });

    expect(workspaceItems(view)[1]).toMatchObject({ disabled: true, hint: "Only for a project with Git" });

    await view.get("form").trigger("submit");

    expect(posts[0]).toMatchObject({ folder: "project-folder" });
});

it("starts in a project just made once its files are ready", async () => {
    const making = projectChoice("atlas", true, true);
    const preparing = { ...making, option: { ...making.option, isUnavailable: true }, folders: [] };
    const view = page({
        projects: [preparing] as unknown as NewChatFormData["projects"],
        defaultProject: "atlas",
    });

    expect(propOf(view, "[data-new-chat-start]", "disabled")).toBe(true);

    const projects = [making] as unknown as NewChatFormData["projects"];

    await view.setProps({ form: { ...form, projects, defaultProject: "atlas" } });

    expect(propOf(view, "[data-new-chat-start]", "disabled")).toBe(false);
    expect(workspaceItems(view)).toHaveLength(2);
});

it("shows the command that starts the chat for a project on the user's machine, in place of Start chat", () => {
    const local = { ...projectChoice("p7", true, false), startCommand: "cd '/Users/someone/site' && journal" };
    const view = page({ projects: [local], defaultProject: "p7" } as Partial<NewChatFormData>);

    expect(view.get("[data-new-chat-start-command]").text()).toContain(form.startCommandLine);
    expect(view.find("[data-new-chat-start]").exists()).toBe(false);
    expect(view.find("[data-new-chat-folder]").exists()).toBe(false);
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
        renewal: null,
        endedTitle: "This command no longer works",
        endedText: "Make a new one.",
        connectingTitle: "Connecting a local project",
        commandLine: "Run this in your project's folder.",
        waitingLabel: "Waiting",
        expiresLabel: "Expires at",
        copyLabel: "Copy",
        copiedLabel: "Copied",
        cancelLabel: "Cancel",
        cancelHref: "/setup/local",
        project: null,
        startedAt: null,
    };
}

it("makes the local project from its button beside the project list", async () => {
    const view = page({ localStarts: [localStart(null)] } as unknown as Partial<NewChatFormData>);

    expect(visits).toHaveLength(0);

    (view.getComponent("[data-new-chat-local]") as VueWrapper).vm.$emit("click");

    expect(visits[0]).toMatchObject({ url: "/setup/local", data: { next: expect.stringContaining("connecting=1") } });
});

it("shows only the command while it connects, keeps waiting once the command was used, and opens the started chat", async () => {
    const view = page({
        isConnecting: true,
        localStarts: [localStart("curl x | sh")],
    } as unknown as Partial<NewChatFormData>);

    expect(view.get("form").attributes("style")).toContain("display: none");
    expect(view.find("local-project-connecting-stub").exists()).toBe(true);

    await view.setProps({ form: { ...form, isConnecting: true, localStarts: [localStart(null)] } });

    expect(view.find("local-project-connecting-stub").exists()).toBe(true);

    await view.setProps({
        form: { ...form, isConnecting: true, localStarts: [localStart(null)], startedChatHref: "/chats/1" },
    });

    expect(opened).toEqual(["/chats/1"]);
});

it("withdraws the project on Cancel and opens no chat after it", async () => {
    const view = page({
        isConnecting: true,
        localStarts: [localStart("curl x | sh")],
    } as unknown as Partial<NewChatFormData>);

    (view.getComponent({ name: "LocalProjectConnecting" }) as VueWrapper).vm.$emit("cancel");

    expect(deletes).toEqual(["/setup/local"]);

    await view.setProps({
        form: { ...form, isConnecting: true, localStarts: [localStart(null)], startedChatHref: "/chats/1" },
    });

    expect(opened).toEqual([]);
});
