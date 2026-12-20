// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { router } from "@inertiajs/vue3";
import { beforeEach, describe, expect, it, vi } from "vitest";

const post = vi.fn();
vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useForm: (values: Record<string, string>) => ({ ...values, errors: {}, processing: false, post, reset: vi.fn() }),
}));

const { default: AddAccountDialog } = await import("./AddAccountDialog.vue");

const dialog = {
    dialog: { key: "accounts.add" },
    title: "Add an account",
    providers: [
        {
            value: "codex",
            mark: { label: "Codex", markUrl: "/codex.svg", hasBrandColours: false },
            signIns: [
                {
                    value: "login",
                    isLogin: true,
                    opensPage: false,
                    title: "Sign in with ChatGPT",
                    line: "Enter a code",
                    aside: "Subscription",
                    secretLabel: null,
                    steps: [],
                    command: null,
                },
                {
                    value: "secret",
                    isLogin: false,
                    opensPage: false,
                    title: "API key",
                    line: "Paste a key",
                    aside: "API",
                    secretLabel: "API key",
                    steps: [],
                    command: null,
                },
            ],
        },
    ],
    providerLabel: "Provider",
    methodLabel: "How to sign in",
    chooseHint: "Choose a way to sign in to continue.",
    continueLabel: "Continue",
    backLabel: "Back",
    connectLabel: "Connect",
    nameLabel: "Name",
    connectingText: "Connecting",
    connectedTitle: "Connected",
    doneLabel: "Done",
    url: "/setup/accounts",
    loginUrl: "/accounts/logins",
    startingText: "Starting",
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
    createdAt: "2026-12-18T09:00:00Z",
    updatedAt: "2026-12-18T09:00:00Z",
};

async function chooseSignIn(index: number): Promise<void> {
    const cards = [...document.body.querySelectorAll<HTMLElement>("[role='radio']")].slice(-2);
    cards[index]?.click();
    await flushPromises();
    [...document.body.querySelectorAll("button")].find((button) => button.textContent?.includes("Continue"))?.click();
    await flushPromises();
}

describe("AddAccountDialog", () => {
    beforeEach(() => post.mockReset());

    it("posts a pasted login, asking no name", async () => {
        post.mockClear();
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [], connectedAccounts: [] },
            attachTo: document.body,
        });

        await chooseSignIn(1);
        const form = [...document.body.querySelectorAll("form")].at(-1);

        expect(form?.querySelectorAll("input")).toHaveLength(1);

        form?.dispatchEvent(new Event("submit", { cancelable: true }));
        await flushPromises();

        expect(post).toHaveBeenCalledWith("/setup/accounts", expect.anything());
        view.unmount();
    });

    it("reads only the accounts again once the account is connected", async () => {
        const reload = vi.spyOn(router, "reload").mockImplementation(() => undefined);
        post.mockImplementation((_url: string, options: { onSuccess?: () => void }) => options.onSuccess?.());
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [], connectedAccounts: [] },
            attachTo: document.body,
        });

        await chooseSignIn(1);
        [...document.body.querySelectorAll("form")].at(-1)?.dispatchEvent(new Event("submit", { cancelable: true }));
        await flushPromises();

        expect(reload).toHaveBeenCalledWith({ only: ["accounts"] });
        reload.mockRestore();
        post.mockReset();
        view.unmount();
    });

    it("starts the provider's login at once, asking no name, and shows its device code with Copy once it waits, without opening a tab", async () => {
        const open = vi.spyOn(window, "open");
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [] as (typeof waitingLogin)[], connectedAccounts: [] },
            attachTo: document.body,
        });
        post.mockImplementation(async (url: string, options: { onSuccess?: () => void }) => {
            if (url !== dialog.loginUrl) return;

            await view.setProps({ accountLogins: [waitingLogin], connectedAccounts: [] });
            options.onSuccess?.();
        });

        await chooseSignIn(0);
        await flushPromises();

        expect(post).toHaveBeenCalledWith("/accounts/logins", expect.anything());
        expect(document.body.querySelector("[data-device-code]")?.textContent?.trim()).toBe("FAKE-CODE1");
        expect(document.body.querySelector("[data-copy-device-code]")).not.toBeNull();
        expect(document.body.querySelector("[data-open-sign-in]")?.getAttribute("href")).toBe(waitingLogin.challengeUrl);
        expect(document.body.querySelector("[data-sign-in-head]")?.classList).toContain("px-4");
        expect(open).not.toHaveBeenCalled();
        open.mockRestore();
        view.unmount();
    });

    it("opens a tab that waits on its own page for the sign-in address, when the provider's page opens by itself", async () => {
        const [codex] = dialog.providers;
        const [login, secret] = codex.signIns;
        const withPage = { ...dialog, providers: [{ ...codex, signIns: [{ ...login, opensPage: true }, secret] }] };
        const tab = { location: { replace: vi.fn() }, document: document.implementation.createHTMLDocument() };
        const open = vi.spyOn(window, "open").mockReturnValue(tab as unknown as Window);
        const view = mount(AddAccountDialog, {
            props: { addAccount: withPage, accountLogins: [] as (typeof waitingLogin)[], connectedAccounts: [] },
            attachTo: document.body,
        });
        post.mockImplementation(async (url: string, options: { onSuccess?: () => void }) => {
            if (url !== dialog.loginUrl) return;

            await view.setProps({ accountLogins: [waitingLogin], connectedAccounts: [] });
            options.onSuccess?.();
        });

        await chooseSignIn(0);
        await flushPromises();

        expect(open).toHaveBeenCalledWith("", "_blank");
        expect(tab.document.body.textContent).toBe(dialog.openingText);
        expect(tab.location.replace).toHaveBeenCalledWith(`/accounts/sign-in?login=${waitingLogin.id}`);
        open.mockRestore();
        view.unmount();
    });

    it("starts a provider's only way to sign in without asking which", async () => {
        const onlyLogin = {
            ...dialog,
            providers: [{ ...dialog.providers[0]!, signIns: [dialog.providers[0]!.signIns[0]!] }],
        };
        const open = vi.spyOn(window, "open").mockReturnValue(null);
        const view = mount(AddAccountDialog, {
            props: { addAccount: onlyLogin, accountLogins: [], connectedAccounts: [] },
            attachTo: document.body,
        });

        [...document.body.querySelectorAll("button")]
            .find((button) => button.textContent?.includes("Continue"))
            ?.click();
        await flushPromises();

        expect(post).toHaveBeenCalledWith("/accounts/logins", expect.anything());
        open.mockRestore();
        view.unmount();
    });

    it("goes on with the sign-in its address names, and starts again after one that failed", async () => {
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [waitingLogin], connectedAccounts: [] },
            attachTo: document.body,
        });

        expect(document.body.querySelector("[data-device-code]")?.textContent?.trim()).toBe("FAKE-CODE1");

        await view.setProps({ accountLogins: [{ ...waitingLogin, status: "failed" as const, failure: "Refused" }] });
        document.body.querySelector<HTMLElement>("[data-try-again]")?.click();
        await flushPromises();

        expect(document.body.querySelectorAll("[role='radio']").length).toBeGreaterThan(0);
        view.unmount();
    });

    it("sends the code only once it is submitted, and then shows one spinner without the buttons", async () => {
        const codeLogin = { ...waitingLogin, challengeCode: null };
        post.mockImplementation((_url: string, options?: { onSuccess?: () => void }) => options?.onSuccess?.());
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [codeLogin], connectedAccounts: [] },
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
        expect(document.body.querySelector("[data-account-buttons]")).toBeNull();
        view.unmount();
    });

    it("saves the name given on Connected with Done", async () => {
        const account = {
            label: "Claude account 2",
            renameUrl: "/actions/UpdateAccountCommand/01JAAAAAAAAAAAAAAAAAAAAAAA",
        };
        const reload = vi.spyOn(router, "reload").mockImplementation(() => undefined);
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [waitingLogin], connectedAccounts: [] as (typeof account)[] },
            attachTo: document.body,
        });

        await view.setProps({
            accountLogins: [{ ...waitingLogin, status: "connected" as const }],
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
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [waitingLogin], connectedAccounts: [] },
            attachTo: document.body,
        });

        document.body.querySelector<HTMLElement>(`[aria-label='${dialog.backLabel}']`)?.click();
        await flushPromises();

        expect(post).toHaveBeenCalledWith(`/accounts/logins/${waitingLogin.id}/cancel`, expect.anything());
        view.unmount();
    });

    it("cancels the running sign-in when the dialog closes", () => {
        const view = mount(AddAccountDialog, {
            props: { addAccount: dialog, accountLogins: [waitingLogin], connectedAccounts: [] },
            attachTo: document.body,
        });

        view.unmount();

        expect(post).toHaveBeenCalledWith(`/accounts/logins/${waitingLogin.id}/cancel`, expect.anything());
    });
});
