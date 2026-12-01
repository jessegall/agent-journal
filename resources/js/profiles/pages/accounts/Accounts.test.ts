// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import Accounts from "./Accounts.vue";
import type { AccountItemData, DriverChoiceData } from "@library/CoreTypes";

const visits = vi.hoisted(() => [] as string[]);

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    useForm: (fields: Record<string, string>) =>
        reactive({ ...fields, errors: {}, processing: false, submit: () => undefined, reset: () => undefined }),
    router: { visit: (route: { url: string }) => visits.push(route.url) },
}));

const work: AccountItemData = { id: "acc-1", label: "Work", driver: "claude", driverLabel: "Claude Code" };
const drivers: DriverChoiceData[] = [
    { key: "claude", label: "Claude Code", loginLabel: "Setup token", markUrl: "", markTone: "own" },
    { key: "codex", label: "Codex", loginLabel: "OpenAI API key", markUrl: "", markTone: "own" },
];

describe("the Accounts page", () => {
    it("lists each account with its driver and asks the first driver's login to add one", () => {
        const view = mount(Accounts, { props: { accounts: [work], drivers } });

        expect(view.text()).toContain("Work");
        expect(view.text()).toContain("Claude Code");
        expect(view.text()).toContain("Setup token");
    });

    it("shows that there is no account yet", () => {
        const view = mount(Accounts, { props: { accounts: [], drivers } });

        expect(view.text()).toContain("No accounts yet");
    });

    it("removes an account at its own address", async () => {
        const view = mount(Accounts, { props: { accounts: [work], drivers } });

        await view.findAll("button").find((button) => button.text() === "Remove")?.trigger("click");

        expect(visits.at(-1)).toContain("acc-1");
    });
});
