// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import AddAccountWizard from "@components/addAccount/AddAccountWizard.vue";
import Accounts from "./Accounts.vue";

const post = vi.hoisted(() => vi.fn());
const reload = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: { post, reload, replaceProp: vi.fn(), visit: vi.fn(), on: vi.fn() },
    usePage: () => ({ flash: {} }),
}));

vi.mock("@/composables/protectedView", () => ({
    protectedViewGeneration: { value: 0 },
    trackProtectedRead: () => () => undefined,
}));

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
    signInReceipt: null,
};
const wizardProps = {
    addMethods: [{ driver: "claude-code", methods: [] }],
    addAttempts: [],
    addRecords: [],
};
const stubs = { AddAccountWizard: true, DriverIcon: true, Dialog: { template: "<div><slot /></div>" } };

type Visit = { only: string[]; onSuccess: () => void; onNetworkError: () => boolean };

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

    it("reads nothing of the wizard while its dialog is closed", () => {
        reload.mockClear();
        const view = mount(Accounts, { props: page, global: { stubs } });

        expect(reload).not.toHaveBeenCalled();
        expect(view.findComponent(AddAccountWizard).exists()).toBe(false);
    });

    it("opens the add-account wizard on the driver whose card is chosen once its three reads are there", async () => {
        reload.mockClear();
        const view = mount(Accounts, { props: page, global: { stubs } });

        await view.get('[data-setup-driver="claude-code"]').trigger("click");

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload.mock.calls[0][0].only).toEqual(["addMethods", "addAttempts", "addRecords"]);
        expect(view.find("[data-wizard-opening]").exists()).toBe(true);

        await view.setProps(wizardProps);
        (reload.mock.calls[0][0] as Visit).onSuccess();
        await view.vm.$nextTick();

        const wizard = view.getComponent(AddAccountWizard);
        expect(wizard.props("request")).toEqual({ kind: "driver", driver: "claude-code" });
        expect(wizard.props("methods")).toEqual(wizardProps.addMethods);
        expect(wizard.props("accountFormKey")).toBe("addAttempts");
    });

    it("offers Retry when the read is lost, and reads the three together again", async () => {
        reload.mockClear();
        const view = mount(Accounts, { props: page, global: { stubs } });

        await view.get('[data-setup-driver="claude-code"]').trigger("click");
        (reload.mock.calls[0][0] as Visit).onNetworkError();
        await view.vm.$nextTick();
        await view.get("[data-wizard-retry]").trigger("click");

        expect(reload).toHaveBeenCalledTimes(2);
        expect(reload.mock.calls[1][0].only).toEqual(["addMethods", "addAttempts", "addRecords"]);
        expect(view.findComponent(AddAccountWizard).exists()).toBe(false);
    });

    it("names each driver by whose account it takes, and notes the projects that need no account", () => {
        const view = mount(Accounts, { props: page, global: { stubs } });

        expect(view.get('[data-setup-driver="claude-code"]').text()).toContain(page.driverChoices[0].line);
        expect(view.get("[data-setup-note]").text()).toBe(page.projectNotes[0]);
    });
});
