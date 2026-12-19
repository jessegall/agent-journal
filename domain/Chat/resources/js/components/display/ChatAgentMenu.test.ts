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
    agent: {
        actorId: "01JACTORAAAAAAAAAAAAAAAAAA",
        name: "Ada",
        mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
        line: "Claude · sonnet",
        href: "/agents/a1",
        contextMenu: { mark: "record/agent:a1" },
        settings: [
            {
                title: "Model",
                choices: [{ label: "sonnet", action: modelAction, isCurrent: true }],
            },
        ],
        settingsNote: null,
    },
};

it("opens with the agent's settings and no panels, which open from the page's menu", async () => {
    const page = mount(hosted(ChatAgentMenu), { props: { menu }, attachTo: document.body });

    await page.get("[data-agent-menu-trigger]").trigger("click");

    expect(document.querySelector("[data-agent-setting='model']")?.textContent).toContain("sonnet");
    expect(document.querySelector("[data-agent-panel]")).toBeNull();
    page.unmount();
});
