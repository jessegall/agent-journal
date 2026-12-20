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
    context: null,
    accountLimits: null,
    settings: [],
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
};

function openMenu(shown: object) {
    const menu = { label: "Agent menu", agent: { ...agent, ...shown } };
    const page = mount(hosted(ChatAgentMenu), { props: { menu }, attachTo: document.body });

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

    expect(page.get("[data-agent-menu-trigger]").text()).toContain("Opus");
    expect(post).not.toHaveBeenCalled();

    await vi.advanceTimersByTimeAsync(400);

    expect(post).toHaveBeenCalledOnce();
    expect(post.mock.calls[0][0]).toBe(choices.saveHref);
    page.unmount();
});

it("shows a line in place of the choices for an agent in a terminal", async () => {
    const page = openMenu({ choices: null, settingsNote: "Change it in the terminal" });

    await vi.advanceTimersByTimeAsync(10);

    expect(document.querySelector("[data-agent-settings-note]")).not.toBeNull();
    expect(document.querySelector("[data-effort-track]")).toBeNull();
    page.unmount();
});
