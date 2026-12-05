// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import AddAccountWizard from "../../profiles/components/addAccount/AddAccountWizard.vue";
import Accounts from "./Accounts.vue";

const post = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit: vi.fn(), on: vi.fn() } }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 5,
    stepKey: "accounts",
    setupTitle: "Welcome",
    position: 5,
    stepCount: 6,
    dismissLabel: "Not right now",
};
const page = {
    cursor,
    title: "Connect an account",
    line: "A line",
    addLabel: "Add an account",
    continueChoice: "continue",
    continueLabel: "Continue",
    skipLabel: "Skip for now",
    backChoice: "back",
    backLabel: "Back",
    accountItems: [],
    addForm: { rows: [], attempts: [], methods: [] },
};
const stubs = { AddAccountWizard: true };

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

    it("opens the add-account wizard on a new account", async () => {
        const view = mount(Accounts, { props: page, global: { stubs } });

        await view.get("[data-setup-add-account]").trigger("click");

        expect(view.getComponent(AddAccountWizard).props("request")).toEqual({ kind: "new" });
    });
});
