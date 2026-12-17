// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { NewChatFormData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: AgentAccountList } = await import("./AgentAccountList.vue");

const form = {
    agentLabel: "Agent",
    accounts: [],
    addAccountLabel: "Add an account",
    addAccountLine: "Sign in to another driver",
    addAccountHref: "/accounts/add",
} as unknown as NewChatFormData;

it("offers Add an account as a row like an account, with a dashed mark and a line under its name", () => {
    const list = mount(AgentAccountList, { props: { form, accountId: "" } });
    const row = list.get("[data-add-account]");

    expect(row.get("[data-mark-frame]").classes()).toContain("border-dashed");
    expect(row.text()).toBe("Add an accountSign in to another driver");
});
