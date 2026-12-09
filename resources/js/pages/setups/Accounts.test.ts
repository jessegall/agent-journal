// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import AddAccountWizard from "@components/addAccount/AddAccountWizard.vue";
import Accounts from "./Accounts.vue";

const post = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit: vi.fn(), on: vi.fn() }, usePage: () => ({ flash: {} }) }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 5,
    stepKey: "accounts",
    setupTitle: "Welcome",
    stage: 4,
    stageCount: 4,
    isLast: false,
    dismissLabel: "Skip",
};
const page = {
    cursor,
    layout: {
        title: "Connect an account",
        line: "A line",
        back: { label: "Back", choice: "back" },
        options: [],
        isCentred: false,
        isWide: false,
    },
    driverChoices: [{ driver: "claude-code", title: "Claude Code", line: "Sign in with your Claude account." }],
    projectNotes: ["agent-journal runs on your machine and uses its login there. It needs no account."],
    anotherLabel: "Connect another account",
    continueChoice: "continue",
    skipLabel: "Skip for now",
    accountItems: [],
    addForm: { records: [], attempts: [], methods: [{ driver: "claude-code", methods: [] }] },
    signInReceipt: null,
};
const stubs = { AddAccountWizard: true, DriverIcon: true };

describe("the accounts step", () => {
    it("offers to skip while no account is there, and moves on with the revision it shows", async () => {
        post.mockClear();
        const view = mount(Accounts, { props: page, global: { stubs } });

        const action = view.findAll("button").find((button) => button.text() === page.skipLabel);
        await action?.trigger("click");

        expect(post).toHaveBeenCalledWith(expect.stringContaining(`${cursor.runId}/choices/continue`), {
            revision: cursor.revision,
        });
    });

    it("opens the add-account wizard on the driver whose card is chosen", async () => {
        const view = mount(Accounts, { props: page, global: { stubs } });

        await view.get('[data-setup-driver="claude-code"]').trigger("click");

        expect(view.getComponent(AddAccountWizard).props("request")).toEqual({ kind: "driver", driver: "claude-code" });
    });

    it("names each driver by whose account it takes, and notes the projects that need no account", () => {
        const view = mount(Accounts, { props: page, global: { stubs } });

        expect(view.get('[data-setup-driver="claude-code"]').text()).toContain(page.driverChoices[0].line);
        expect(view.get("[data-setup-note]").text()).toBe(page.projectNotes[0]);
    });
});
