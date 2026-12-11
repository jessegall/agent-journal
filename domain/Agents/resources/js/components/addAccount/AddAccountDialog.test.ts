// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const post = vi.fn();
vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useForm: (values: Record<string, string>) => ({ ...values, errors: {}, processing: false, post }),
}));

const { default: AddAccountDialog } = await import("./AddAccountDialog.vue");

const dialog = {
    dialog: "accounts.add",
    title: "Add an account",
    providers: [
        {
            value: "claude",
            mark: { label: "Claude", markUrl: "/claude.svg", hasOwnColours: true },
            methodTitle: "Setup token",
            methodLine: "Paste the token",
            secretLabel: "Setup token",
            secretHint: "Paste the token",
        },
    ],
    providerLabel: "Provider",
    methodLabel: "How to sign in",
    chooseHint: "Choose a way to sign in to continue.",
    nameLabel: "Name",
    nameHint: "A name",
    continueLabel: "Continue",
    backLabel: "Back",
    connectLabel: "Connect",
    connectedTitle: "Connected",
    doneLabel: "Done",
    url: "/setup/accounts",
};

describe("AddAccountDialog", () => {
    it("asks for the login once a way to sign in is chosen, and posts it", async () => {
        const view = mount(AddAccountDialog, { props: { dialog }, attachTo: document.body });

        expect(document.body.textContent).toContain("Choose a way to sign in to continue.");

        const signInCard = [...document.body.querySelectorAll<HTMLElement>("[role='radio']")].at(-1);
        signInCard?.click();
        await flushPromises();
        const continueButton = [...document.body.querySelectorAll("button")].find((button) =>
            button.textContent?.includes("Continue"),
        );
        continueButton?.click();
        await flushPromises();
        const loginForm = [...document.body.querySelectorAll("form")].at(-1);
        loginForm?.dispatchEvent(new Event("submit", { cancelable: true }));
        await flushPromises();

        expect(document.body.textContent).toContain("Setup token");
        expect(post).toHaveBeenCalledWith("/setup/accounts", expect.anything());
        view.unmount();
    });
});
