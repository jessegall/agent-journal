// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import AddAccountWizard from "../../profiles/components/addAccount/AddAccountWizard.vue";
import Accounts from "./Accounts.vue";

const post = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit: vi.fn(), on: vi.fn() } }));
vi.mock("@/framework/appContext", () => ({ useAppContext: () => ({ driverLabel: (driver: string) => driver }) }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 5,
    stepKey: "accounts",
    setupTitle: "Welcome",
    stage: 4,
    stageCount: 4,
    isLast: false,
    dismissLabel: "Not right now",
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
        finishLaterLine: "Finish later",
    },
    signInLine: "Sign in with your account.",
    anotherLabel: "Connect another account",
    continueChoice: "continue",
    skipLabel: "Skip for now",
    accountItems: [],
    addForm: { rows: [], attempts: [], methods: [{ driver: "claude-code", methods: [] }] },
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
});
