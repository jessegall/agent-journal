// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { FoundSignInData, TunnelsData, TunnelServiceData } from "@generated/types/journallinks";
import type { SubmittedForm } from "@shared/testing/inertiaForms";

const submitted: SubmittedForm[] = vi.hoisted(() => []);
const chosen = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", async () => {
    const { standInInertia } = await import("@shared/testing/inertiaPage");
    const { standInForm } = await import("@shared/testing/inertiaForms");

    return standInInertia({ useForm: standInForm(submitted) });
});

vi.mock("@shared/usePageActions", () => ({
    useHostedActions: () => ({ linkOf: () => undefined, choose: chosen }),
}));

const { default: Tunnels } = await import("./Tunnels.vue");

const form = {
    fields: [{ name: "key", label: "Key", type: "key" as const, note: null, laterStep: null }],
    pastedKeyFields: [],
    storeHref: "/sign-in",
    keyPicker: null,
};

const use = { label: "Use" } as TunnelServiceData["use"];
const takeOver = { label: "Use it" } as FoundSignInData["use"];

const question = {
    title: "Switch?",
    endsLabel: "Ends for good",
    ends: [{ name: "Spring stock", journal: "Supplier" }],
    stays: [],
    confirm: "End 1 chat and switch",
    oldAddress: null,
    newAddress: null,
};

const accountForm = {
    ...form,
    fields: ["server", "username"].map((name) => ({ ...form.fields[0], name, label: name, type: "text" as const })),
};

function service(key: string, changes: Partial<TunnelServiceData>): TunnelServiceData {
    const states = {
        isUsed: false,
        isOpen: false,
        canSignIn: false,
        state: null,
        use: null,
        useQuestion: null,
        opens: null,
        caution: null,
        form,
    };

    return {
        key,
        name: key,
        icon: "tunler",
        line: "",
        ...states,
        signedInAs: {},
        found: [],
        machineLine: null,
        signedInAt: null,
        question: null,
        warning: null,
        ...changes,
    };
}

async function fillIn(view: ReturnType<typeof show>, answers: Record<string, string>): Promise<void> {
    for (const [field, answer] of Object.entries(answers)) {
        await view.get(`[data-sign-in-field="${field}"] input`).setValue(answer);
    }

    await view.get("[data-sign-in-form]").trigger("submit");
}

function show(services: TunnelServiceData[], needsSignIn = false) {
    const address = { state: "On", tone: "good" as const, note: "Tunler", since: null, address: "https://a.example" };
    const tunnels: TunnelsData = {
        address: { ...address, isWorking: !needsSignIn, needsSignIn, close: use, closeQuestion: null, open: null },
        services,
        uses: [],
        offers: [],
        disabled: [],
    };

    return mount(defineComponent({ render: () => h(Tunnels, { tunnels }) }));
}

describe("the page Tunnels", () => {
    beforeEach(() => {
        chosen.mockClear();
        submitted.length = 0;
        document.body.innerHTML = "";
    });

    it("opens the form of a service in place, one at a time, and closes it again", async () => {
        const view = show([service("first", { canSignIn: true }), service("second", { canSignIn: true })]);

        await view.findAll("[data-tunnel-sign-in]")[0].trigger("click");
        await view.get('[data-tunnel-service="second"] [data-tunnel-pick]').trigger("click");

        expect(view.findAll("[data-sign-in-form]")).toHaveLength(1);
        expect(view.get('[data-tunnel-service="second"]').find("[data-sign-in-form]").exists()).toBe(true);

        await view.get("[data-sign-in-cancel]").trigger("click");

        expect(view.find("[data-sign-in-form]").exists()).toBe(false);
    });

    it("uses another service somebody signed in to with one press on its mark", async () => {
        const view = show([service("first", { isUsed: true }), service("second", { use })]);

        await view.get('[data-tunnel-service="first"] [data-tunnel-pick]').trigger("click");

        expect(chosen).not.toHaveBeenCalled();

        await view.get('[data-tunnel-service="second"] [data-tunnel-pick]').trigger("click");

        expect(chosen).toHaveBeenCalledWith(use);
    });

    it("says a signed-in service is not in use and turns a turned-off one on with its button", async () => {
        const state = "Signed in, not in use";
        const view = show([service("first", { use, state }), service("second", { isUsed: true, use, state })]);

        expect(view.get('[data-tunnel-service="first"] [data-tunnel-state]').text()).toBe(state);

        await view.get('[data-tunnel-service="second"] [data-tunnel-use]').trigger("click");

        expect(chosen).toHaveBeenCalledWith(use);
    });

    it("signs in again to the service in use from beside the address", async () => {
        const view = show([service("first", {}), service("second", { isUsed: true, canSignIn: true })], true);

        await view.get("[data-address-sign-in]").trigger("click");

        expect(view.get('[data-tunnel-service="second"]').find("[data-sign-in-form]").exists()).toBe(true);
    });

    it("names the chats a switch ends before it does it, and leaves them when it is cancelled", async () => {
        const view = show([service("first", { isUsed: true }), service("second", { use, useQuestion: question })]);

        await view.get("[data-tunnel-use]").trigger("click");

        expect(document.body.querySelector("[data-question-ends]")?.textContent).toContain("Spring stock");

        document.body.querySelector<HTMLElement>("[data-question-cancel]")?.click();

        expect(chosen).not.toHaveBeenCalled();

        await view.get("[data-tunnel-use]").trigger("click");
        document.body.querySelector<HTMLElement>("[data-question-confirm]")?.click();

        expect(chosen).toHaveBeenCalledWith(use);
    });

    it("asks before another account signs in, and not for the same one", async () => {
        const signedInAs = { server: "tunnel.example", username: "smith" };
        const used = { isUsed: true, canSignIn: true, form: accountForm, signedInAs, question };
        const view = show([service("first", used)], true);

        await view.get("[data-address-sign-in]").trigger("click");
        await fillIn(view, { server: "https://Tunnel.example/", username: "Smith" });

        expect(submitted).toHaveLength(1);

        await fillIn(view, { server: "tunnel.example", username: "river" });

        expect(submitted).toHaveLength(1);

        document.body.querySelector<HTMLElement>("[data-question-confirm]")?.click();

        expect(submitted).toHaveLength(2);
    });

    it("takes a sign-in of the computer over beside the form, and asks first when that ends chats", async () => {
        const found = [{ line: "smith · b.example", answers: { username: "smith" }, use: takeOver }];
        const view = show([
            service("first", { canSignIn: true, found }),
            service("second", { canSignIn: true, found, question }),
        ]);

        await view.findAll("[data-tunnel-sign-in]")[0].trigger("click");

        expect(view.find("[data-sign-in-form]").exists()).toBe(true);

        await view.get("[data-found-use]").trigger("click");

        expect(chosen).toHaveBeenCalledWith(takeOver);

        chosen.mockClear();

        await view.get('[data-tunnel-service="second"] [data-tunnel-sign-in]').trigger("click");
        await view.get("[data-found-use]").trigger("click");

        expect(chosen).not.toHaveBeenCalled();

        document.body.querySelector<HTMLElement>("[data-question-confirm]")?.click();

        expect(chosen).toHaveBeenCalledWith(takeOver);
    });

    it("shows the line in place of the form until it runs out", async () => {
        const line = { command: "curl -fsSL a | sh", question: "Use your key? [y/N]", cancel: use as never };
        const later = new Date(Date.now() + 9.5 * 60_000).toISOString();
        const past = new Date(Date.now() - 1000).toISOString();

        const view = show([
            service("first", { canSignIn: true, machineLine: { ...line, expiresAt: later } }),
            service("second", { canSignIn: true, machineLine: { ...line, expiresAt: past } }),
        ]);

        await view.findAll("[data-tunnel-sign-in]")[0].trigger("click");

        expect(view.get("[data-machine-question]").text()).toBe("Use your key? [y/N]");
        expect(view.find("[data-sign-in-form]").exists()).toBe(false);

        await view.get("[data-machine-cancel]").trigger("click");

        expect(chosen).toHaveBeenCalledWith(use);

        await view.get('[data-tunnel-service="second"] [data-tunnel-sign-in]').trigger("click");

        expect(view.find("[data-sign-in-form]").exists()).toBe(true);
    });

    it("offers only the form on a phone, which has no terminal", async () => {
        const matches = vi
            .spyOn(window, "matchMedia")
            .mockImplementation(
                (query) =>
                    Object.assign(new EventTarget(), { matches: query === "(pointer: coarse)", media: query }) as never,
            );

        const found = [{ line: "smith · b.example", answers: {}, use: takeOver }];
        const view = show([service("first", { canSignIn: true, found })]);

        await view.get("[data-tunnel-sign-in]").trigger("click");
        await view.vm.$nextTick();

        expect(view.find("[data-found-sign-in]").exists()).toBe(false);
        expect(view.find("[data-sign-in-form]").exists()).toBe(true);

        matches.mockRestore();
    });
});
