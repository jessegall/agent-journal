// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";

type SentForm = {
    submit: ReturnType<typeof vi.fn>;
    sent: () => Record<string, unknown>;
    errors: Record<string, string>;
    code?: string;
    label?: string;
};

const forms: SentForm[] = [];
const pageProps = reactive({ drivers: undefined as typeof declaredStyles | undefined, signInReceiptsVersion: 0 });

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: pageProps }),
    useForm: (fields: Record<string, unknown>) => {
        let shape: () => Record<string, unknown> = () => ({ ...fields });
        const form = reactive({
            ...fields,
            errors: {} as Record<string, string>,
            processing: false,
            submit: vi.fn(),
            sent: () => shape(),
            transform(next: () => Record<string, unknown>) {
                shape = next;

                return form;
            },
            optimistic() {
                return form;
            },
            reset() {
                Object.assign(form, fields);
            },
            clearErrors() {
                form.errors = {};
            },
            setError(field: string, message: string) {
                form.errors = { ...form.errors, [field]: message };
            },
        });
        forms.push(form as unknown as SentForm);

        return form;
    },
    Link: { template: "<a><slot /></a>" },
    router: { reload: vi.fn() },
}));
vi.mock("@generated/routes/accounts", () => ({
    startSignIn: () => ({ url: "/accounts/sign-ins", method: "post" }),
    signInAgain: ({ account }: { account: string }) => ({
        url: `/accounts/${account}/sign-in-again`,
        method: "post",
    }),
    submitCode: ({ attempt }: { attempt: string }) => ({
        url: `/accounts/sign-ins/${attempt}/code`,
        method: "post",
    }),
    cancelSignIn: ({ attempt }: { attempt: string }) => ({
        url: `/accounts/sign-ins/${attempt}`,
        method: "delete",
    }),
    rename: ({ account }: { account: string }) => ({
        url: `/accounts/${account}/name`,
        method: "put",
    }),
    challenge: ({ attempt }: { attempt: string }) => ({
        url: `/accounts/sign-ins/${attempt}/challenge`,
    }),
    signInReceipt: ({ query }: { query: Record<string, string> }) => ({
        url: `/accounts/sign-ins/receipt?key=${query.key}&driver=${query.driver}`,
    }),
}));
// The sign-in receipt is a loader read; a test queues the receipts the server answers, in order.
const receipts: unknown[] = vi.hoisted(() => []);
vi.mock("@shared/loaders", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@shared/loaders")>()),
    load: () => Promise.resolve({ status: "ok", value: receipts.shift() ?? { status: "pending" } }),
}));
vi.mock("@shared/xsrfToken", () => ({ xsrfToken: () => "token" }));
vi.mock("@shared/usePageChanges", () => ({
    formSendingHooks: () => ({
        onStart: () => undefined,
        onFinish: () => undefined,
    }),
}));

import { declaredStyles } from "@shared/testing/driverStyles";

pageProps.drivers = declaredStyles;
import type {
    AccountSummaryData,
    DriverMethodsData,
    SignInAttemptData,
    SignInMethodData,
    SignInStatus,
} from "@generated/types/accounts";

const { default: AddAccountWizard } = await import("./AddAccountWizard.vue");
const { router } = await import("@inertiajs/vue3");

const claudeMethods: SignInMethodData[] = [
    {
        method: "oauth",
        isSecret: false,
        secretSource: null,
        billingNote: "Your Claude subscription pays for what agents use.",
        title: "Sign in with Claude",
        description: "Opens Claude's sign-in page.",
        billingLabel: "Subscription",
    },
    {
        method: "api_key",
        isSecret: true,
        billingNote: "Billed to the API key, apart from any subscription.",
        title: "API key",
        description: "Paste a key from the Anthropic Console.",
        billingLabel: "API",
        secretSource: "In the Anthropic Console, open API keys and create a key.",
    },
];
const methods: DriverMethodsData[] = [
    { driver: "claude-code", methods: claudeMethods },
    { driver: "codex", methods: [claudeMethods[0]] },
];

function attempt(status: SignInStatus, fields: Partial<SignInAttemptData> = {}): SignInAttemptData {
    return {
        id: "attempt-1",
        driver: "claude-code",
        method: "api_key",
        type: "new_account",
        accountId: null,
        resultAccountId: null,
        status,
        isAwaitingSignIn: status === "starting" || status === "waiting",
        expiresAt: "2026-11-21T12:00:00+00:00",
        refusal: null,
        ...fields,
    };
}

function accountRecord(id: string, label: string): AccountSummaryData {
    return {
        id,
        driver: "claude-code",
        label,
        signIn: claudeMethods[1],
        status: "authenticated",
        identity: null,
        workspace: null,
        isActive: false,
        isStartDefault: false,
        startModel: null,
        startEffort: null,
        runningCount: 0,
        checkedAt: null,
        expiresAt: null,
        nameRevision: 0,
        recentStarts: [],
    };
}

function openWizard(accountFormProp?: string) {
    return mount(AddAccountWizard, {
        attachTo: document.body,
        global: { stubs: { teleport: true } },
        props: { request: { kind: "new" }, methods, attempts: [], records: [], accountFormProp },
    });
}

function button(view: ReturnType<typeof openWizard>, label: string) {
    const found = view
        .findAll("button")
        .find((candidate) => candidate.text().includes(label) || candidate.attributes("aria-label") === label);

    if (found === undefined) {
        throw new Error(`No button ${label}`);
    }

    return found;
}

beforeEach(() => {
    forms.length = 0;
    vi.stubGlobal(
        "fetch",
        vi.fn(async () => ({
            ok: true,
            json: async () => ({ address: null, code: null }),
        })),
    );
});

afterEach(() => {
    vi.unstubAllGlobals();
    vi.mocked(router.reload).mockReset();
});

describe("AddAccountWizard", () => {
    it.each(["claude-code", "codex"])("shows the %s challenge on New chat without reopening", async (driver) => {
        const view = openWizard("addAccountForm");
        if (driver === "codex") {
            await button(view, "Codex").trigger("click");
        }
        vi.mocked(fetch).mockResolvedValue(
            new Response(JSON.stringify({ address: "https://example.test/sign-in", code: "CODE" })),
        );

        await view.findAll('[role="radio"]')
            .find((card) => card.text().includes("Sign in with Claude"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        expect(forms[0].submit).toHaveBeenCalledWith(
            expect.anything(),
            expect.objectContaining({ only: ["addAccountForm"] }),
        );
        await view.setProps({ attempts: [attempt("starting", { method: "oauth", driver })] });
        expect(view.find('a[target="_blank"]').exists()).toBe(false);
        await view.setProps({ attempts: [attempt("waiting", { method: "oauth", driver })] });
        await flushPromises();
        expect(view.get('a[target="_blank"]').attributes("href")).toBe("https://example.test/sign-in");
    });

    it("starts one sign-in however often Continue is pressed", async () => {
        const view = openWizard();
        await flushPromises();
        const [start] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        const continueButton = button(view, "Continue");
        void continueButton.trigger("click");
        await continueButton.trigger("click");

        expect(start.submit).toHaveBeenCalledTimes(1);
    });

    it("opens a draft of an agent with its driver and its way to sign in chosen", async () => {
        const view = mount(AddAccountWizard, {
            attachTo: document.body,
            global: { stubs: { teleport: true } },
            props: {
                request: { kind: "drafted", driver: "claude-code", method: "api_key", name: "Team" },
                methods,
                attempts: [],
                records: [],
            },
        });
        await flushPromises();
        const key = view.findAll('[role="radio"]').find((card) => card.text().includes("API key"));

        expect(key?.attributes("aria-checked")).toBe("true");
        view.unmount();
    });

    it("follows a sign-in that was already running when its start joins it", async () => {
        const running = attempt("waiting", { method: "oauth" });
        const view = mount(AddAccountWizard, {
            attachTo: document.body,
            global: { stubs: { teleport: true } },
            props: { request: { kind: "new" }, methods, attempts: [running], records: [] },
        });
        await flushPromises();

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("Sign in with Claude"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await flushPromises();

        expect(fetch).toHaveBeenCalledWith(expect.stringContaining("attempt-1"), expect.anything());
    });

    it("refuses a key past its byte bound with a field error and sends nothing", async () => {
        const view = openWizard();
        await flushPromises();
        const [start, , , answer] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        expect(start.submit).toHaveBeenCalledTimes(1);
        await view.setProps({ attempts: [attempt("waiting")] });
        await flushPromises();

        await view.find('input[type="password"]').setValue("é".repeat(2049));
        await view.find("form").trigger("submit");

        expect(answer.submit).not.toHaveBeenCalled();
        expect(view.text()).toContain("it takes 1 to 4096 bytes");
    });

    it("shows the whole sign-in link to select when the browser refuses the copy", async () => {
        vi.stubGlobal(
            "fetch",
            vi.fn(async () => ({
                ok: true,
                json: async () => ({
                    address: "https://claude.ai/oauth/authorize?state=1",
                    code: null,
                }),
            })),
        );
        Object.defineProperty(navigator, "clipboard", {
            configurable: true,
            value: {
                writeText: vi.fn(async () => Promise.reject(new Error("denied"))),
            },
        });
        const view = openWizard();
        await flushPromises();

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("Sign in with Claude"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({
            attempts: [attempt("waiting", { method: "oauth" })],
        });
        await flushPromises();
        await button(view, "Copy link").trigger("click");
        await flushPromises();

        expect(view.text()).toContain("Copy failed.");
        const link = view.findAll("input").find((input) => input.attributes("readonly") !== undefined);
        expect((link!.element as HTMLInputElement).value).toBe("https://claude.ai/oauth/authorize?state=1");
    });

    it("reconnects a start whose reply was lost to the attempt its key started", async () => {
        receipts.push({ status: "pending" }, { status: "started", attemptId: "attempt-1" });
        vi.useFakeTimers();
        const view = openWizard();
        await flushPromises();
        const [start] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        const options = start.submit.mock.calls[0][1];
        options.onFinish();
        await flushPromises();

        expect(view.text()).toContain("Reconnecting to the sign-in…");

        await view.setProps({ attempts: [attempt("waiting")] });
        pageProps.signInReceiptsVersion++;
        await flushPromises();

        expect(view.text()).toContain("Where to get it.");
        expect(start.submit).toHaveBeenCalledTimes(1);
        vi.useRealTimers();
    });

    it("shows a running subscription sign-in with Resume when a key was asked for", async () => {
        const view = openWizard();
        await flushPromises();

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({
            attempts: [attempt("waiting", { method: "oauth" })],
        });
        await flushPromises();

        expect(view.text()).toContain("This sign-in is already running");
        expect(view.find('input[type="password"]').exists()).toBe(false);

        await button(view, "Resume").trigger("click");

        expect(view.text()).not.toContain("This sign-in is already running");
        expect(view.text()).toContain("Starting the sign-in…");
        expect(view.find('input[type="password"]').exists()).toBe(false);
    });

    it("joins a renewal already running when it opens on it, and says it is starting", async () => {
        const view = mount(AddAccountWizard, {
            attachTo: document.body,
            global: { stubs: { teleport: true } },
            props: {
                request: {
                    kind: "again",
                    driver: "claude-code",
                    accountId: "account-1",
                },
                methods,
                attempts: [
                    attempt("starting", {
                        type: "sign_in_again",
                        accountId: "account-1",
                        method: "api_key",
                    }),
                ],
                records: [],
            },
        });
        await flushPromises();

        expect(view.text()).toContain("Starting the sign-in…");
    });

    it("renews a key with its own words and keeps the field shut while the sign-in starts", async () => {
        const view = mount(AddAccountWizard, {
            attachTo: document.body,
            global: { stubs: { teleport: true } },
            props: {
                request: {
                    kind: "again",
                    driver: "claude-code",
                    accountId: "account-1",
                },
                methods,
                attempts: [],
                records: [],
            },
        });
        const renewal = {
            type: "sign_in_again" as const,
            accountId: "account-1",
            method: "api_key" as const,
        };
        await view.setProps({
            attempts: [attempt("starting", renewal)],
        });
        await flushPromises();

        expect(view.text()).toContain("Starting the sign-in…");
        expect(view.find('input[type="password"]').exists()).toBe(false);
        expect(button(view, "Replace key").attributes("disabled")).toBeDefined();

        await view.setProps({ attempts: [attempt("waiting", renewal)] });
        await flushPromises();
        await view.find('input[type="password"]').setValue("fake-new-key");
        expect(button(view, "Replace key").attributes("disabled")).toBeUndefined();

        await view.setProps({
            attempts: [
                attempt("complete", {
                    ...renewal,
                    resultAccountId: "account-1",
                }),
            ],
            records: [accountRecord("account-1", "Work key")],
        });
        await flushPromises();

        expect(view.text()).toContain("Key replaced");
        expect(view.text()).not.toContain("Name this account");
        view.unmount();
    });

    it("says a browser renewal reconnected the account", async () => {
        const view = openWizard();
        await view.setProps({
            request: { kind: "resume", attemptId: "attempt-1" },
            attempts: [
                attempt("complete", {
                    type: "sign_in_again",
                    accountId: "account-1",
                    resultAccountId: "account-1",
                    method: "oauth",
                }),
            ],
        });
        await flushPromises();

        expect(view.text()).toContain("Account reconnected");
        view.unmount();
    });

    it("names the exact new row of a login with no email once the list has it", async () => {
        const view = openWizard();
        const added = attempt("complete", {
            method: "oauth",
            resultAccountId: "account-2",
        });
        await view.setProps({
            request: { kind: "resume", attemptId: "attempt-1" },
            attempts: [added],
            records: [accountRecord("account-1", "First")],
        });
        await flushPromises();

        expect(view.text()).not.toContain("Name this account");

        await view.setProps({
            records: [accountRecord("account-1", "First"), accountRecord("account-2", "Claude Code subscription")],
        });
        await flushPromises();

        expect(view.text()).toContain("Name this account");
        expect((view.find("input").element as HTMLInputElement).value).toBe("Claude Code subscription");
        view.unmount();
    });

    it("offers only the way back to the accounts for a duplicate with no account it may read", async () => {
        const view = openWizard();
        await view.setProps({
            request: { kind: "resume", attemptId: "attempt-1" },
            attempts: [attempt("already_added", { resultAccountId: null })],
        });
        await flushPromises();

        expect(button(view, "Back to the accounts").exists()).toBe(true);
        expect(view.text()).not.toContain("Show the account");
        expect(view.text()).not.toContain("Choose another way");

        await view.setProps({
            attempts: [attempt("already_added", { resultAccountId: "account-1" })],
        });
        await button(view, "Show the account").trigger("click");
        expect(view.emitted("close")).toEqual([["shown", "account-1"]]);
        view.unmount();
    });

    it("clears a key whose reply was lost and asks again only while the attempt still waits", async () => {
        const view = openWizard();
        await flushPromises();
        const [, , , answer] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({ attempts: [attempt("waiting")] });
        await flushPromises();
        await view.find('input[type="password"]').setValue("fake-api-key");
        await view.find("form").trigger("submit");
        answer.submit.mock.calls[0][1].onFinish();
        await flushPromises();

        expect(answer.code).toBe("");
        expect(view.text()).toContain("Your last answer did not arrive.");

        await view.setProps({ attempts: [attempt("checking")] });
        expect(view.text()).not.toContain("Your last answer did not arrive.");
        expect(view.text()).toContain("Checking the sign-in with Claude Code…");
        view.unmount();
    });

    it("tells an expired and an interrupted sign-in apart, each with Start again", async () => {
        const view = openWizard();

        for (const [status, text] of [
            ["expired", "The sign-in took too long and was stopped."],
            ["interrupted", "The sign-in stopped before your answer reached it"],
        ] as const) {
            await view.setProps({
                request: { kind: "resume", attemptId: "attempt-1" },
                attempts: [attempt(status)],
            });
            await flushPromises();

            expect(view.text()).toContain(text);
            expect(button(view, "Start again").exists()).toBe(true);
        }

        view.unmount();
    });

    it("offers Retry when the sign-in page cannot be read, and closes on a denial with nothing kept", async () => {
        const statuses = [0, 200, 403];
        vi.stubGlobal(
            "fetch",
            vi.fn(async () => {
                const status = statuses.shift();

                if (status === 0) {
                    throw new Error("offline");
                }

                return {
                    ok: status === 200,
                    status,
                    json: async () => ({ address: null, code: null }),
                };
            }),
        );
        const view = openWizard();
        await flushPromises();

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("Sign in with Claude"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({
            attempts: [attempt("waiting", { method: "oauth" })],
        });
        await flushPromises();

        expect(view.text()).toContain("Could not reach the journal for this sign-in.");

        await button(view, "Retry").trigger("click");
        await flushPromises();
        expect(view.text()).toContain("Starting the sign-in…");
        expect(view.emitted("close")).toBeUndefined();

        await view.setProps({
            attempts: [attempt("waiting", { method: "oauth", id: "attempt-2" })],
        });
        await view.setProps({
            request: { kind: "resume", attemptId: "attempt-2" },
        });
        await flushPromises();
        expect(view.emitted("close")).toEqual([["waiting"]]);
        view.unmount();
    });

    it("follows one renewal in two tabs to the same result for that account", async () => {
        const renewing = {
            type: "sign_in_again" as const,
            accountId: "account-1",
            method: "oauth" as const,
        };
        const tab = () =>
            mount(AddAccountWizard, {
                attachTo: document.body,
                global: { stubs: { teleport: true } },
                props: {
                    request: {
                        kind: "again",
                        driver: "claude-code",
                        accountId: "account-1",
                    },
                    methods,
                    attempts: [],
                    records: [accountRecord("account-1", "Work")],
                },
            });
        const tabs = [tab(), tab()];
        await flushPromises();

        for (const view of tabs) {
            await view.setProps({ attempts: [attempt("waiting", renewing)] });
            await view.setProps({
                attempts: [
                    attempt("complete", {
                        ...renewing,
                        resultAccountId: "account-1",
                    }),
                ],
            });
            await flushPromises();

            expect(view.text()).toContain("Account reconnected");
            expect(view.text()).toContain("Work");
        }

        const renewals = forms.filter((form) =>
            form.submit.mock.calls.some(([route]) => route.url === "/accounts/account-1/sign-in-again"),
        );
        expect(renewals).toHaveLength(2);
        expect(renewals.map((form) => form.submit.mock.calls[0][1].headers["Idempotency-Key"])).toHaveLength(2);
        tabs.forEach((view) => view.unmount());
    });

    it("walks a key sign-in from the choice to the account added", async () => {
        const view = openWizard();
        await flushPromises();
        const [start, , , answer] = forms;

        expect(view.findAll('[data-step-bar][data-done="true"]')).toHaveLength(1);
        expect(button(view, "Continue").attributes("disabled")).toBeDefined();
        expect(view.text()).toContain("Choose a way to sign in to continue.");

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");

        expect(start.submit).toHaveBeenCalledWith({ url: "/accounts/sign-ins", method: "post" }, expect.anything());
        expect(start.sent()).toMatchObject({
            driver: "claude-code",
            method: "api_key",
        });
        expect(view.text()).toContain("Starting the sign-in…");
        expect(view.findAll('[data-step-bar][data-done="true"]')).toHaveLength(2);

        await view.setProps({ attempts: [attempt("waiting")] });
        await flushPromises();

        expect(view.text()).toContain("Where to get it.");
        expect(view.text()).toContain("Kept in the account's own folder and never shown again.");

        await view.find('input[type="password"]').setValue("fake-api-key");
        await view.find("form").trigger("submit");

        expect(answer.submit).toHaveBeenCalledWith(
            { url: "/accounts/sign-ins/attempt-1/code", method: "post" },
            expect.anything(),
        );
        expect(answer.code).toBe("fake-api-key");

        await view.setProps({ attempts: [attempt("checking")] });
        expect(view.text()).toContain("Checking the sign-in with Claude Code…");
        expect(view.findAll('[data-step-bar][data-done="true"]')).toHaveLength(3);

        await view.setProps({
            attempts: [attempt("complete", { resultAccountId: "account-1" })],
            records: [accountRecord("account-1", "Claude Code API key 2")],
        });
        await flushPromises();

        expect(view.text()).toContain("Name this account");
        const field = view.find<HTMLInputElement>('[id^="new-account-name-"]');
        expect(field.element.value).toBe("Claude Code API key 2");

        await field.setValue("Work key");
        await view.find("form").trigger("submit");
        const naming = forms.find((form) => form.label === "Work key")!;
        expect(naming.submit).toHaveBeenCalledWith(
            { url: "/accounts/account-1/name", method: "put" },
            expect.anything(),
        );

        naming.submit.mock.calls[0][1].onSuccess();
        await view.setProps({ records: [accountRecord("account-1", "Work key")] });
        expect(view.text()).toContain("Account added");
        expect(view.text()).toContain("Work key");
        expect(view.find('[data-mark="done"]').exists()).toBe(true);

        await button(view, "Done").trigger("click");
        expect(view.emitted("close")).toEqual([["closed", "account-1"]]);
        view.unmount();
    });

    it("shows a refused key sign-in with the provider's reason and starts it again", async () => {
        const view = openWizard();
        await flushPromises();
        const [start] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({ attempts: [attempt("waiting")] });
        await view.setProps({
            attempts: [
                attempt("failed", {
                    refusal: "The provider did not accept the key or login. Check it and try again.",
                }),
            ],
        });

        expect(view.text()).toContain("The provider did not accept the key or login. Check it and try again.");
        expect(view.find('[data-mark="grey"]').exists()).toBe(true);

        await button(view, "Start again").trigger("click");
        expect(start.submit).toHaveBeenCalledTimes(2);
        expect(start.sent()).toMatchObject({
            driver: "claude-code",
            method: "api_key",
        });

        await button(view, "Back").trigger("click");
        expect(view.findAll('[data-step-bar][data-done="true"]')).toHaveLength(1);
        expect(button(view, "Continue").attributes("disabled")).toBeUndefined();
        view.unmount();
    });

    it("asks before closing while the sign-in waits, and keeps the field error under the field", async () => {
        const view = openWizard();
        await flushPromises();
        const [, , cancelling, answer] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({ attempts: [attempt("waiting")] });
        answer.errors.code = "This is not a key.";
        await flushPromises();
        expect(view.text()).toContain("This is not a key.");

        await view.find('button[aria-label="Close"]').trigger("click");
        expect(view.text()).toContain("Keep the sign-in waiting?");
        expect(view.emitted("close")).toBeUndefined();

        await button(view, "Cancel sign-in").trigger("click");
        expect(cancelling.submit).toHaveBeenCalledWith(
            { url: "/accounts/sign-ins/attempt-1", method: "delete" },
            expect.anything(),
        );
        expect(view.emitted("close")).toBeUndefined();

        cancelling.submit.mock.calls[0][1].onSuccess();
        cancelling.submit.mock.calls[0][1].onFinish();
        expect(view.emitted("close")).toEqual([["cancelled"]]);
        view.unmount();
    });

    it("goes back to the choice only once the host acknowledges the cancel", async () => {
        const view = openWizard();
        await flushPromises();
        const [, , cancelling] = forms;

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({ attempts: [attempt("waiting")] });
        await flushPromises();

        await button(view, "Back").trigger("click");
        const options = cancelling.submit.mock.calls[0][1];
        options.onFinish();
        await flushPromises();
        expect(view.text()).toContain("Where to get it.");

        await button(view, "Back").trigger("click");
        const second = cancelling.submit.mock.calls[1][1];
        second.onSuccess();
        second.onFinish();
        await flushPromises();
        expect(view.findAll('[role="radio"]').length).toBeGreaterThan(0);
        view.unmount();
    });

    it("leaves a waiting sign-in with Keep waiting and ends a sign-in cancelled elsewhere", async () => {
        const view = openWizard();
        await flushPromises();

        await view
            .findAll('[role="radio"]')
            .find((card) => card.text().includes("API key"))!
            .trigger("click");
        await button(view, "Continue").trigger("click");
        await view.setProps({ attempts: [attempt("waiting")] });
        await flushPromises();

        await view.setProps({ attempts: [attempt("cancelled")] });
        await flushPromises();
        expect(view.text()).toContain("The sign-in was cancelled.");
        expect(view.find('input[type="password"]').exists()).toBe(false);

        await view.setProps({
            attempts: [attempt("waiting", { id: "attempt-2" })],
        });
        await view.setProps({
            request: { kind: "resume", attemptId: "attempt-2" },
        });
        await flushPromises();
        await view.find('button[aria-label="Close"]').trigger("click");
        await button(view, "Keep waiting").trigger("click");
        expect(view.emitted("close")).toEqual([["waiting"]]);
        view.unmount();
    });
});
