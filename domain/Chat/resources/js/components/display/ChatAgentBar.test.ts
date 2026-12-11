// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { post: () => undefined },
}));

const { default: ChatAgentBar } = await import("./ChatAgentBar.vue");

const bar = {
    doing: "npm test",
    isWorking: true,
    agent: {
        name: "Ada",
        mark: { label: "Claude", markUrl: "/claude.svg", hasOwnColours: true },
        line: "Claude · sonnet",
        href: "/agents/a1",
        settings: [
            {
                title: "Model",
                choices: [{ label: "sonnet", url: "/actions/UpdateAgentCommand/a1?model=sonnet", isCurrent: true }],
            },
        ],
    },
    menuLabel: "Agent menu",
    openAgentLabel: "Open the agent",
    activityLabel: "Recent activity",
};

it("shows what the agent is doing and opens its menu with its page and recent activity", async () => {
    const view = mount(ChatAgentBar, { props: { bar }, attachTo: document.body });

    expect(view.get("[data-running-command]").text()).toBe("npm test");

    await view.get("[data-agent-menu-trigger]").trigger("click");
    expect(document.querySelector("[data-agent-menu] a")?.getAttribute("href")).toBe("/agents/a1");

    expect(document.querySelector("[data-agent-setting='model']")?.textContent).toContain("sonnet");

    (document.querySelector("[data-agent-activity]") as HTMLButtonElement).click();
    expect(view.emitted("activity")).toHaveLength(1);
    view.unmount();
});
