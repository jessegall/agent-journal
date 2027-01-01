// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, nextTick, ref, toRaw } from "vue";
import { useNewChat, type NewChatForm } from "./useNewChat";

const low = { key: "low", label: "Low" };
const high = { key: "high", label: "High" };
const ultra = { key: "ultra", label: "Ultra" };

const claude = {
    id: "claude",
    driver: "claude",
    models: [{ key: "sonnet", label: "Sonnet" }],
    efforts: [low, high],
    defaultEffort: "low",
};
const codex = {
    id: "codex",
    driver: "codex",
    models: [{ key: "luna", label: "Luna" }],
    efforts: [low, high, ultra],
    defaultEffort: "low",
};

const reviewer = { value: "reviewer", label: "Reviewer", driver: "claude", model: "sonnet", effort: "high" };
const profile = { key: "profile", label: "Profile", emptyLabel: "No profile", options: [reviewer], start: null };

function projectOf(value: string) {
    return { option: { value, label: value }, folders: [] };
}

const codexHere = { ...codex, id: "codex-here" };

function chatOn(account: string, model: string, effort: string) {
    const isOnOwnMachine = ref(false);
    const form = ref({
        name: null,
        accounts: [claude, codex],
        machineAccounts: [claude, codexHere],
        projects: [projectOf("garden"), projectOf("shed")],
        repositories: [{ project: "shed", name: "acme/shed", isOpened: false }],
        choices: [profile],
        start: { account, model, effort, project: null },
        sendHref: "/chats",
    } as unknown as NewChatForm);

    let chat!: ReturnType<typeof useNewChat>;

    const page = mount(
        defineComponent({
            setup() {
                chat = useNewChat(
                    () => form.value,
                    () => isOnOwnMachine.value,
                );

                return () => null;
            },
        }),
    );

    return { chat, form, page, isOnOwnMachine };
}

beforeEach(() => sessionStorage.clear());

it("takes the highest effort an account has, and goes back to the wanted one with an account that has it", () => {
    const { chat } = chatOn("codex", "luna", "low");

    chat.chooseEffort("ultra");
    chat.chooseModel("claude", "sonnet");
    expect(chat.values.effort).toBe("high");

    chat.chooseModel("codex", "luna");
    expect(chat.values.effort).toBe("ultra");
});

it("takes the model and effort an option brings on an account of its driver", () => {
    const { chat } = chatOn("codex", "luna", "low");

    chat.chooseOption("profile", "reviewer");

    expect(chat.values.choices).toEqual({ profile: "reviewer" });
    expect(chat.values.account).toBe("claude");
    expect(chat.values.model).toBe("sonnet");
    expect(chat.values.effort).toBe("high");
});

it("takes an account that comes while the page is open, and keeps what was typed", async () => {
    const { chat, form } = chatOn("", "", "");

    form.value = { ...form.value, accounts: [] } as NewChatForm;
    await nextTick();
    chat.values.body = "The export crashes";
    chat.chooseOption("profile", "reviewer");

    form.value = { ...form.value, accounts: [codex, claude] } as unknown as NewChatForm;
    await nextTick();
    expect(chat.values.account).toBe("claude");
    expect(chat.values.model).toBe("sonnet");
    expect(chat.values.effort).toBe("high");
    expect(chat.values.body).toBe("The export crashes");
});

it("chooses a project that comes after you began to add one, and no other", async () => {
    const { chat, form } = chatOn("claude", "sonnet", "low");

    form.value = { ...form.value, projects: [...form.value.projects, projectOf("beacon")] } as NewChatForm;
    await nextTick();
    expect(chat.values.project).toBe("");

    chat.isAwaitingProject.value = true;
    form.value = { ...form.value, projects: [...form.value.projects, projectOf("orchard")] } as NewChatForm;
    await nextTick();
    expect(chat.values.project).toBe("orchard");
});

it("keeps what you typed when the page is opened again", async () => {
    const first = chatOn("claude", "sonnet", "low");

    first.chat.values.body = "The export crashes";
    await nextTick();
    first.page.unmount();

    expect(chatOn("claude", "sonnet", "low").chat.values.body).toBe("The export crashes");
});

it("keeps the repository of a project closed when it is offered that way, until it is opened", async () => {
    const { chat } = chatOn("claude", "sonnet", "low");

    chat.chooseProject("shed");
    await nextTick();
    expect(chat.repository.value?.name).toBe("acme/shed");
    expect(chat.values.isRepositoryOpened).toBe(false);

    chat.values.isRepositoryOpened = true;
    chat.chooseProject("garden");
    await nextTick();
    expect(chat.values.isRepositoryOpened).toBe(true);
});

it("opens the repository for a machine, and leaves the machine when it is closed again", async () => {
    const { chat } = chatOn("claude", "sonnet", "low");

    chat.chooseProject("shed");
    await nextTick();
    chat.values.machine = "Laptop 2";
    await nextTick();
    expect(chat.values.isRepositoryOpened).toBe(true);
    expect(chat.values.machine).toBe("Laptop 2");

    chat.values.isRepositoryOpened = false;
    await nextTick();
    expect(chat.values.machine).toBe("");
});

it("sends the same chat under one key until it is answered, and a changed one under another", () => {
    const { chat } = chatOn("claude", "sonnet", "low");
    const post = vi.spyOn(chat.values, "post").mockImplementation(() => {});
    const keys: string[] = [];
    const send = () => {
        chat.send();
        keys.push(chat.values.requestKey);
    };

    chat.values.body = "The export crashes";
    send();
    send();
    chat.values.body = "The import crashes";
    send();
    post.mock.lastCall?.[1]?.onSuccess?.({} as never);
    send();
    post.mock.lastCall?.[1]?.onError?.({});
    send();

    expect(keys[0]).toHaveLength(32);
    expect(keys[1]).toBe(keys[0]);
    expect(new Set(keys).size).toBe(4);
});

it("holds the bytes of a chosen file itself", async () => {
    const { chat } = chatOn("codex", "luna", "low");
    const chosen = new File(["12345"], "shot.png");

    chat.values.files = [chosen];

    await vi.waitFor(() => expect(toRaw(chat.values.files[0])).not.toBe(chosen));
    expect(await chat.values.files[0].text()).toBe("12345");
});

it("offers the accounts of your machine for a chat there, and keeps the program that was chosen", async () => {
    const { chat, isOnOwnMachine } = chatOn("codex", "luna", "high");

    isOnOwnMachine.value = true;
    await nextTick();

    expect(chat.accounts.value.map((offered) => offered.id)).toEqual(["claude", "codex-here"]);
    expect(chat.values.account).toBe("codex-here");
    expect(chat.values.effort).toBe("high");

    chat.values.machine = "";
    isOnOwnMachine.value = false;
    await nextTick();

    expect(chat.values.account).toBe("codex");
});

it("offers the accounts of your machine once one of your machines is chosen", async () => {
    const { chat } = chatOn("codex", "luna", "low");

    chat.values.machine = "laptop";
    await nextTick();

    expect(chat.values.account).toBe("codex-here");
});
