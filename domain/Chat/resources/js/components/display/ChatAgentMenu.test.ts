// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { shell } from "@shared/testing/shellTesting";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    useProp: () => ({ value: { value: null } }),
    useForm: (values: object) => reactive({ ...values, processing: false, post }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: ChatAgentMenu } = await import("./ChatAgentMenu.vue");
const { hosted } = await import("@shared/testing/pageActionHost");

const agent = {
    actorId: "01JACTORAAAAAAAAAAAAAAAAAA",
    name: "Ada",
    mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
    line: "Claude · Sonnet",
    href: "/agents/a1",
    contextMenu: null,
    settings: [],
    pills: [],
};

const choices = {
    accounts: [
        {
            id: "a1",
            label: "Work",
            driver: "claude",
            mark: agent.mark,
            models: [
                { key: "sonnet", label: "Sonnet" },
                { key: "opus", label: "Opus" },
            ],
            efforts: [
                { key: "low", label: "Low" },
                { key: "high", label: "High" },
            ],
            defaultEffort: "low",
        },
    ],
    account: "a1",
    model: "sonnet",
    effort: "low",
    saveHref: "/chats/1/agent",
    wait: null,
};

const coordinator = {
    icon: "id-card",
    label: "Profile",
    name: "Coordinator",
    line: "Development · Addresses 2",
    href: "/profiles/p1",
};

function openMenu(shown: object, profile: object = coordinator) {
    const menu = { label: "Agent menu", agent: { ...agent, ...shown }, headings: [profile], switches: null };
    const page = mount(hosted(ChatAgentMenu), { props: { menu, usage: null }, attachTo: document.body });

    void page.get("[data-agent-menu-trigger]").trigger("click");

    return page;
}

beforeEach(() => {
    vi.useFakeTimers();
    post.mockClear();
});

afterEach(() => vi.useRealTimers());

it("shows a chosen model at once and saves the last choice in one go", async () => {
    const page = openMenu({ choices, settingsNote: null });

    await vi.advanceTimersByTimeAsync(10);
    document.querySelectorAll<HTMLElement>("[data-agent-menu] [role=menuitemradio]")[1].click();
    await vi.advanceTimersByTimeAsync(10);

    expect(page.get("[data-agent-menu-trigger]").text()).toBe("Ada");
    expect(post).not.toHaveBeenCalled();

    await vi.advanceTimersByTimeAsync(400);

    expect(post).toHaveBeenCalledOnce();
    expect(post.mock.calls[0][0]).toBe(choices.saveHref);
    page.unmount();
});

it("says what a change of account waits for", async () => {
    const page = openMenu({ choices: { ...choices, wait: "Changes after this turn" }, settingsNote: null });

    await vi.advanceTimersByTimeAsync(0);

    expect(document.body.querySelector("[data-account-wait]")?.textContent).toContain("Changes after this turn");

    page.unmount();
});

it("shows a line in place of the choices for an agent in a terminal", async () => {
    const page = openMenu({ choices: null, settingsNote: "Change it in the terminal" });

    await vi.advanceTimersByTimeAsync(10);

    expect(document.querySelector("[data-agent-settings-note]")).not.toBeNull();
    expect(document.querySelector("[data-effort-track]")).toBeNull();
    page.unmount();
});

it.each([
    ["with choices", { choices, settingsNote: null }],
    ["in a terminal", { choices: null, settingsNote: "Change it in the terminal" }],
])("shows the profile of an agent %s, which opens it", async (_, shown) => {
    const page = openMenu(shown);

    await vi.advanceTimersByTimeAsync(10);

    const profile = document.querySelector("[data-agent-heading]");

    expect(profile?.textContent).toContain("Coordinator");
    expect(profile?.textContent).toContain("Development · Addresses 2");
    expect(profile?.querySelector("a")?.getAttribute("href")).toBe("/profiles/p1");
    page.unmount();
});

it("shows that an agent has no profile, without a link", async () => {
    const page = openMenu({ choices, settingsNote: null }, { name: "None", line: null, href: null });

    await vi.advanceTimersByTimeAsync(10);

    const profile = document.querySelector("[data-agent-heading]");

    expect(profile?.textContent).toContain("None");
    expect(profile?.querySelector("a")).toBeNull();
    page.unmount();
});
