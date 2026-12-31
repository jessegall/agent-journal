// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { router } from "@inertiajs/vue3";
import { beforeEach, describe, expect, it, vi } from "vitest";

const post = vi.fn();
vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useForm: (values: Record<string, string>) => ({ ...values, errors: {}, processing: false, post, reset: vi.fn() }),
}));

const { default: AccountSignIn } = await import("./AccountSignIn.vue");

const dialog = {
    title: "Add an account",
    providers: [
        {
            value: "codex",
            mark: { label: "Codex", markUrl: "/codex.svg", hasBrandColours: false },
            company: "OpenAI",
            opensSignInPage: false,
        },
    ],
    isRenewal: false,
    accountId: null,
    lastFailure: null,
    providerLabel: "Provider",
    continueLabel: "Continue",
    backLabel: "Back",
    nameLabel: "Name",
    connectingText: "Connecting",
    connectedTitle: "Connected",
    doneLabel: "Done",
    loginUrl: "/accounts/logins",
    startingText: "Starting",
    preparingText: "Preparing",
    dockerAwayText: "Docker for agents is not running",
    openingText: "Opening",
    signInStepTitle: "Sign in",
    signInStepLine: "It opened in a new tab",
    openLinkLabel: "Open the sign-in page",
    codeStepTitle: "Paste the code",
    deviceCodeText: "Copy this code",
    devicePageText: "Enter it there",
    codeLabel: "Code",
    codeHint: "Paste the code",
    sendCodeLabel: "Send code",
    waitingText: "Waiting",
    failedTitle: "Failed",
    tryAgainLabel: "Try again",
};

const waitingLogin = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    actorId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
    provider: "codex" as const,
    status: "waiting" as const,
    challengeUrl: "https://auth.openai.com/codex/device",
    challengeCode: "FAKE-CODE1",
    failure: null,
    waitsFor: null,
    accountId: null,
    failureType: null,
    createdAt: "2026-12-18T09:00:00Z",
    updatedAt: "2026-12-18T09:00:00Z",
};

async function pressButton(label: string): Promise<void> {
    [...document.body.querySelectorAll("button")].find((button) => button.textContent?.includes(label))?.click();
    await flushPromises();
}

describe("AccountSignIn", () => {
    beforeEach(() => post.mockReset());

    it("starts the provider's login at once, asking no name, and shows its device code with Copy once it waits, without opening a tab", async () => {
        const open = vi.spyOn(window, "open");
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [] as (typeof waitingLogin)[], connectedAccounts: [] },
            attachTo: document.body,
        });
        post.mockImplementation(async (url: string, options: { onStart?: () => void; onSuccess?: () => void }) => {
            if (url !== dialog.loginUrl) return;

            options.onStart?.();

            await view.setProps({ logins: [waitingLogin], connectedAccounts: [] });
            options.onSuccess?.();
        });

        await pressButton(dialog.continueLabel);
        await flushPromises();

        expect(post).toHaveBeenCalledWith("/accounts/logins", expect.anything());
        expect(document.body.querySelector("[data-device-code]")?.textContent?.trim()).toBe("FAKE-CODE1");
        expect(document.body.querySelector("[data-copy-device-code]")).not.toBeNull();
        expect(document.body.querySelector("[data-open-sign-in]")?.getAttribute("href")).toBe(
            waitingLogin.challengeUrl,
        );
        expect(open).not.toHaveBeenCalled();
        open.mockRestore();
        view.unmount();
    });

    it("opens a tab that waits on its own page for the sign-in address, when the provider's page opens by itself", async () => {
        const withPage = { ...dialog, providers: [{ ...dialog.providers[0]!, opensSignInPage: true }] };
        const tab = { location: { replace: vi.fn() }, document: document.implementation.createHTMLDocument() };
        const open = vi.spyOn(window, "open").mockReturnValue(tab as unknown as Window);
        const view = mount(AccountSignIn, {
            props: { dialog: withPage, logins: [] as (typeof waitingLogin)[], connectedAccounts: [] },
            attachTo: document.body,
        });
        post.mockImplementation(async (url: string, options: { onStart?: () => void; onSuccess?: () => void }) => {
            if (url !== dialog.loginUrl) return;

            options.onStart?.();

            await view.setProps({ logins: [waitingLogin], connectedAccounts: [] });
            options.onSuccess?.();
        });

        await pressButton(dialog.continueLabel);
        await flushPromises();

        expect(open).toHaveBeenCalledWith("", "_blank");
        expect(tab.document.body.textContent).toBe(dialog.openingText);
        expect(tab.location.replace).toHaveBeenCalledWith(`/accounts/sign-in?login=${waitingLogin.id}`);
        open.mockRestore();
        view.unmount();
    });

    it("says so when the sign-in could not start, and tries again with the same provider", async () => {
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [] as (typeof waitingLogin)[], connectedAccounts: [] },
            attachTo: document.body,
        });
        post.mockImplementation((url: string, options?: { onStart?: () => void; onFinish?: () => void }) => {
            if (url !== dialog.loginUrl) return;

            options?.onStart?.();
            options?.onFinish?.();
        });

        await pressButton(dialog.continueLabel);

        expect(document.body.querySelector("[role=alert]")?.textContent).toContain(dialog.failedTitle);

        await pressButton(dialog.tryAgainLabel);

        expect(post.mock.calls.filter(([url]) => url === dialog.loginUrl)).toHaveLength(2);
        view.unmount();
    });

    it("says what a starting sign-in waits for", async () => {
        const starting = { ...waitingLogin, status: "starting" as const, challengeUrl: null };
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [{ ...starting, waitsFor: "docker" as const }], connectedAccounts: [] },
            attachTo: document.body,
        });

        await pressButton(dialog.continueLabel);

        expect(view.text()).toContain(dialog.dockerAwayText);

        await view.setProps({ logins: [{ ...starting, waitsFor: "image" as const }] });

        expect(view.text()).toContain(dialog.preparingText);
        view.unmount();
    });

    it("goes on with the sign-in its address names, and starts again after one that failed", async () => {
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [waitingLogin], connectedAccounts: [] },
            attachTo: document.body,
        });

        expect(document.body.querySelector("[data-device-code]")?.textContent?.trim()).toBe("FAKE-CODE1");

        await view.setProps({ logins: [{ ...waitingLogin, status: "failed" as const, failure: "Refused" }] });
        document.body.querySelector<HTMLElement>("[data-try-again]")?.click();
        await flushPromises();

        expect(document.body.querySelectorAll("[role='radio']").length).toBeGreaterThan(0);
        view.unmount();
    });

    it("sends the code only once it is submitted, and then shows one spinner without the buttons", async () => {
        const codeLogin = { ...waitingLogin, challengeCode: null };
        post.mockImplementation((_url: string, options?: { onSuccess?: () => void }) => options?.onSuccess?.());
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [codeLogin], connectedAccounts: [] },
            attachTo: document.body,
        });
        const input = document.body.querySelector<HTMLInputElement>("[data-account-login] input");

        input!.value = "FAKE#CODE";
        input!.dispatchEvent(new Event("input"));
        await flushPromises();

        expect(post).not.toHaveBeenCalled();

        input!.form!.dispatchEvent(new Event("submit", { cancelable: true }));
        await flushPromises();

        expect(post).toHaveBeenCalledWith(`/accounts/logins/${codeLogin.id}/code`, expect.anything());
        expect(document.body.querySelector("[data-connecting]")?.textContent).toContain(dialog.connectingText);
        expect(document.body.querySelector("[data-account-buttons] [type=submit]")).toBeNull();
        view.unmount();
    });

    it("saves the name given on Connected with Done", async () => {
        const account = {
            label: "Claude account 2",
            renameUrl: "/actions/UpdateAccountCommand/01JAAAAAAAAAAAAAAAAAAAAAAA",
        };
        const reload = vi.spyOn(router, "reload").mockImplementation(() => undefined);
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [waitingLogin], connectedAccounts: [] as (typeof account)[] },
            attachTo: document.body,
        });

        await view.setProps({
            logins: [{ ...waitingLogin, status: "connected" as const }],
            connectedAccounts: [account],
        });
        const input = document.body.querySelector<HTMLInputElement>("[data-account-name] input");

        expect(input?.value).toBe(account.label);

        input!.value = "Work";
        input!.dispatchEvent(new Event("input"));
        [...document.body.querySelectorAll("button")]
            .find((button) => button.textContent?.includes(dialog.doneLabel))
            ?.click();
        await flushPromises();

        expect(post).toHaveBeenCalledWith(account.renameUrl, expect.anything());
        reload.mockRestore();
        view.unmount();
    });

    it("cancels the running sign-in when Back leaves it", async () => {
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [waitingLogin], connectedAccounts: [] },
            attachTo: document.body,
        });

        await pressButton(dialog.backLabel);

        expect(post).toHaveBeenCalledWith(`/accounts/logins/${waitingLogin.id}/cancel`, expect.anything());
        view.unmount();
    });

    it("cancels the running sign-in when the dialog closes", () => {
        const view = mount(AccountSignIn, {
            props: { dialog, logins: [waitingLogin], connectedAccounts: [] },
            attachTo: document.body,
        });

        view.unmount();

        expect(post).toHaveBeenCalledWith(`/accounts/logins/${waitingLogin.id}/cancel`, expect.anything());
    });

    it("signs in to an account again at once, without the choice and without a way back", async () => {
        post.mockClear();
        const view = mount(AccountSignIn, {
            attachTo: document.body,
            props: { dialog: { ...dialog, isRenewal: true }, logins: [], connectedAccounts: [] },
        });
        await flushPromises();

        expect(post.mock.calls[0]?.[0]).toBe(dialog.loginUrl);
        expect(document.body.querySelector("[role=radio]")).toBeNull();
        expect(document.body.querySelector("[data-account-back]")).toBeNull();
        view.unmount();
    });
});
