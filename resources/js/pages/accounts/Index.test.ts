// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
import Accounts from "./Index.vue";
import AccountReader from "./partials/AccountReader.vue";
import type { AccountSummaryData } from "@generated/types/accounts";

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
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
vi.mock("@shared/appContext", () => appContext);
vi.mock("@/framework/appContext", () => appContext);
vi.mock("./partials/AddAccountSection.vue", () => ({
    __esModule: true,
    default: { template: "<div data-add-account-part />" },
}));

const work: AccountSummaryData = {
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

const row = {
    key: "acc-1",
    label: "Work",
    line: null,
    href: "/accounts/acc-1",
    icon: null,
    mark: null,
    markLabel: null,
    account: work,
};
const itemComponent = { owner: null, path: "pages/accounts/partials/AccountItem" };
const addAccount = {
    label: "Add account",
    icon: null,
    href: "/accounts/new",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
};
const actions = { primary: addAccount, secondary: [], menu: [], menuLabel: "More actions" };
const empty = { icon: "accounts", title: "No accounts yet", text: "Add one." } as const;
const start = { icon: "accounts", title: "Accounts", text: "Choose one." } as const;
const layout = listPageLayout({ items: [row], itemComponent, actions, empty, start });
const base = { ...layout };

describe("the Accounts page", () => {
    it("draws each account through the account row with its kind and sign-in state, and asks to choose one", async () => {
        const view = mount(Accounts, { props: base });
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.get("[data-account-row='acc-1']").text()).toContain(
            "Claude Code subscription · default for new agents",
        );
        expect(view.get("[data-account-row='acc-1']").text()).toContain("Signed in");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
    });

    it("says there is no account yet, with the way to add one", () => {
        const view = mount(Accounts, { props: { ...base, ...listPageLayout({ actions, empty }) } });

        expect(view.get("[data-list-page-empty]").text()).toContain("No accounts yet");
        expect(view.get("[data-list-page-empty] [data-page-primary]").text()).toBe("Add account");
    });

    it("reads the chosen account with its defaults for new starts", () => {
        const view = mount(AccountReader, {
            props: {
                target: {
                    rename: {
                        name: "rename",
                        title: "Name",
                        url: "/accounts/acc-1",
                        fields: [],
                        sendLabel: "Name",
                        confirmation: "",
                        draftNoun: null,
                        guidedWay: "",
                        allowsGlobal: false,
                    },
                    account: { ...work, isStartDefault: false },
                    startAccountId: "acc-2",
                    startAccountLabel: "Home",
                    hasStartDefault: true,
                },
            },
        });

        expect(view.get("[data-account-reader]").text()).toContain("Default account for new agents");
        expect(view.get("[data-account-reader]").text()).toContain("New starts run on Home, the default.");
        expect((view.get("[data-account-name]").element as HTMLInputElement).value).toBe("Work");
        expect(view.get("[data-account-reader]").text()).toContain("Remove account");
    });

    it("shows a meter of each usage window of the chosen account", () => {
        const window = {
            limitId: "claude",
            slot: "five_hour",
            usedPercent: 42,
            windowMinutes: 300,
            resetsAt: null,
            observedAt: "2026-12-04T10:00:00Z",
        } as const;
        const view = mount(AccountReader, {
            props: {
                target: {
                    rename: {
                        name: "rename",
                        title: "Name",
                        url: "/accounts/acc-1",
                        fields: [],
                        sendLabel: "Name",
                        confirmation: "",
                        draftNoun: null,
                        guidedWay: "",
                        allowsGlobal: false,
                    },
                    account: { ...work, usage: { windows: [window] } },
                    startAccountId: "acc-1",
                    startAccountLabel: "Work",
                    hasStartDefault: true,
                },
            },
        });

        expect(view.get("[data-account-reader] [aria-valuenow]").attributes("aria-valuenow")).toBe("42");
    });

    it("opens the sign-in beside the list while an account is being added", async () => {
        const slotComponent = { owner: null, path: "pages/accounts/partials/AddAccountSection" };
        const view = mount(Accounts, {
            props: listPageLayout({ slotComponent }),
            attrs: { addForm: { records: [], attempts: [], methods: [] } },
        });
        await flushPromises();

        expect(view.find("[data-add-account-part]").exists()).toBe(true);
    });
});
