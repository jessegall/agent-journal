// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ChatIntegrationData, ChatIntegrationsData } from "@generated/types/integrations";

const choose = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: {}, url: "/chats/1/integrations" }),
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));

const { default: ChatIntegrationsPanel } = await import("./ChatIntegrationsPanel.vue");

function itemOf(values: Partial<ChatIntegrationData>): ChatIntegrationData {
    return {
        key: "sentry",
        name: "Sentry",
        state: "Ready",
        needsSignIn: false,
        isBuiltIn: false,
        reads: 12,
        changes: 74,
        isOn: false,
        href: "/integrations/sentry",
        switch: { label: "Allow without asking", disabledReason: null } as never,
        ...values,
    };
}

function draw(values: Partial<ChatIntegrationsData>) {
    const integrations: ChatIntegrationsData = {
        ownerName: "Redmar",
        isOwner: true,
        items: [itemOf({})],
        manageHref: "/integrations",
        ...values,
    };

    return mount(ChatIntegrationsPanel, { props: { integrations } });
}

it("lets the owner flip Allow all, and shows what reads and what asks when a row opens", async () => {
    const shown = draw({});

    expect(shown.get("[data-chat-integrations-owner]").text()).toContain("Redmar");
    expect(shown.get("[data-chat-integrations-owner]").text()).toContain("You");

    await shown.get("[data-chat-integration-switch]").trigger("click");
    expect(choose).toHaveBeenCalledTimes(1);

    await shown.get("[aria-expanded]").trigger("click");
    expect(shown.get("[data-chat-integration-details]").text()).toContain("Reads 12");
    expect(shown.get("[data-chat-integration-details]").text()).toContain("Ask owner");
});

it("holds the switch back for anyone else, with the reason", async () => {
    choose.mockClear();
    const held = itemOf({ switch: { label: "Allow without asking", disabledReason: "Owner only" } as never });
    const shown = draw({ isOwner: false, items: [held] });

    expect(shown.get("[data-chat-integrations-owner]").text()).toContain("Read only");
    expect(shown.get("[data-chat-integration-switch]").text()).toContain("Owner only");
    await shown.get("[data-chat-integration-switch]").trigger("click");
    expect(choose).not.toHaveBeenCalled();
    expect(shown.find("[data-chat-integrations-manage]").exists()).toBe(false);
});

it("lets the owner choose the GitHub account the agents of the chat work with", async () => {
    choose.mockClear();
    const github = {
        isBuiltIn: true,
        name: "GitHub · octocat",
        switch: { label: "Use here", disabledReason: null } as never,
    };
    const shown = draw({ items: [itemOf(github)] });

    expect(shown.get("[data-chat-integration-switch]").text()).toContain("Use here");
    await shown.get("[data-chat-integration-switch]").trigger("click");
    expect(choose).toHaveBeenCalledTimes(1);

    await shown.get("[aria-expanded]").trigger("click");
    expect(shown.get("[data-chat-integration-details]").text()).toBe("Issues, pull requests, releasesOff");
});

it("shows a built-in service without a switch, and the empty state with the way to connect one", () => {
    const builtIn = draw({ items: [itemOf({ isBuiltIn: true, switch: null, name: "GitHub" })] });

    expect(builtIn.text()).toContain("Built-in");
    expect(builtIn.find("[data-chat-integration-switch]").exists()).toBe(false);

    const empty = draw({ items: [] });

    expect(empty.text()).toContain("No integrations");
    expect(empty.get("[data-chat-integrations-manage]").attributes("href")).toBe("/integrations");
});
