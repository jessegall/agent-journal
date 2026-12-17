// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    useProp: () => ({ value: { value: null } }),
    router: {
        post: vi.fn(),
        reload: () => undefined,
        visit: (...visited: unknown[]) => visit(...visited),
        on: () => () => undefined,
    },
}));

const { default: ChatAgentMenu } = await import("./ChatAgentMenu.vue");
const { hosted } = await import("@shared/testing/pageActionHost");

const modelAction = {
    label: "sonnet",
    icon: null,
    href: "/actions/UpdateAgentCommand/a1?model=sonnet",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post" as const,
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    key: "/actions/UpdateAgentCommand/a1?model=sonnet",
};

const menu = {
    label: "Agent menu",
    panelsLabel: "Beside the chat",
    agent: {
        actorId: "01JACTORAAAAAAAAAAAAAAAAAA",
        name: "Ada",
        mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
        line: "Claude · sonnet",
        href: "/agents/a1",
        contextMenu: "record/agent:a1",
        settings: [
            {
                title: "Model",
                choices: [{ label: "sonnet", action: modelAction, isCurrent: true }],
            },
        ],
        settingsNote: null,
    },
    panels: [
        { key: "activity", label: "Activity", icon: "activity" as const, href: "/chats/c1/activity" },
        { key: "terminal", label: "Terminal", icon: "term" as const, href: "/chats/c1/terminal" },
    ],
};

it("opens below the agent with its settings and the panels beside the chat, the open one ticked", async () => {
    const page = mount(hosted(ChatAgentMenu), { props: { menu, openKey: "terminal" }, attachTo: document.body });

    await page.get("[data-agent-menu-trigger]").trigger("click");

    const panels = [...document.querySelectorAll<HTMLElement>("[data-agent-panel]")];

    expect(document.querySelector("[data-agent-setting='model']")?.textContent).toContain("sonnet");
    expect(panels.map((panel) => panel.dataset.agentPanel)).toEqual(["activity", "terminal"]);
    expect(panels.map((panel) => panel.getAttribute("aria-checked"))).toEqual(["false", "true"]);
    page.unmount();
});

it("switches to the panel chosen and closes", async () => {
    const page = mount(hosted(ChatAgentMenu), { props: { menu }, attachTo: document.body });

    await page.get("[data-agent-menu-trigger]").trigger("click");
    document.querySelector<HTMLElement>("[data-agent-panel='activity']")?.click();
    await page.vm.$nextTick();

    expect(visit).toHaveBeenCalledWith("/chats/c1/activity", expect.objectContaining({ preserveState: true }));
    expect(document.querySelector("[data-agent-menu]")).toBeNull();
    page.unmount();
});
