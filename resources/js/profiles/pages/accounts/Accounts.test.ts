// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Accounts from "./Accounts.vue";
import type { AccountRowData } from "@generated/types/accounts";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, patch: () => undefined, post: () => undefined, on: () => () => undefined },
}));
const appContext = vi.hoisted(() => ({
    useAppContext: () => ({
        driverLabel: (driver: string) => (driver === "codex" ? "Codex" : "Claude Code"),
        driverLook: () => ({ type: "declared", look: { models: ["opus"], efforts: ["high"] } }),
    }),
}));
vi.mock("@library/appContext", () => appContext);
vi.mock("@/framework/appContext", () => appContext);
vi.mock("./AddAccountPart.vue", () => ({ default: { template: "<div data-add-account-part />" } }));

const work: AccountRowData = {
    id: "acc-1",
    driver: "claude-code",
    label: "Work",
    nameRevision: 1,
    signIn: {
        method: "oauth",
        isSecret: false,
        billingNote: "",
        title: "",
        description: "",
        billingLabel: "",
        secretSource: null,
    },
    status: "authenticated",
    identity: null,
    workspace: null,
    isActive: true,
    isStartDefault: true,
    startModel: "opus",
    startEffort: null,
    runningCount: 0,
    checkedAt: null,
    expiresAt: null,
    recentStarts: [],
};

const list = { rows: [work], total: 1, page: 1, lastPage: 1, };

describe("the Accounts page", () => {
    it("shows each account with its kind and sign-in state, and asks to choose one", () => {
        const view = mount(Accounts, { props: { chosen: null, back: null, accounts: list, reader: undefined } });

        expect(view.get("[data-account-row='acc-1']").text()).toContain(
            "Claude Code subscription · default for new starts",
        );
        expect(view.get("[data-account-row='acc-1']").text()).toContain("Signed in");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
    });

    it("says there is no account yet, with the way to add one", () => {
        const none = { ...list, rows: [], total: 0 };
        const view = mount(Accounts, { props: { chosen: null, back: null, accounts: none, reader: undefined } });

        expect(view.get("[data-list-page-empty]").text()).toContain("No accounts yet");
        expect(view.get("[data-list-page-empty] [data-page-primary]").text()).toBe("Add account");
    });

    it("reads the chosen account with its defaults for new starts", () => {
        const view = mount(Accounts, {
            props: {
                chosen: "acc-1",
                back: null,
                accounts: list,
                reader: { account: { ...work, isStartDefault: false }, startAccountId: "acc-2", startAccountLabel: "Home", hasStartDefault: true },
            },
        });

        expect(view.get("[data-account-reader]").text()).toContain("Default for new starts");
        expect(view.get("[data-account-reader]").text()).toContain("New starts run on Home, the default.");
        expect((view.get("[data-account-name]").element as HTMLInputElement).value).toBe("Work");
        expect(view.get("[data-account-reader]").text()).toContain("Remove account");
    });

    it("opens the sign-in beside the list while an account is being added", () => {
        const adding = { ...list, addForm: { rows: [], attempts: [], methods: [] } };
        const view = mount(Accounts, { props: { chosen: null, back: "/?newChat=1", accounts: adding, reader: undefined } });

        expect(view.find("[data-add-account-part]").exists()).toBe(true);
        expect(view.get("[data-page-action]").attributes("href")).toBe("/?newChat=1");
    });
});
