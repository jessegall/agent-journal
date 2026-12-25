// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { TunnelsData, TunnelServiceData } from "@generated/types/journallinks";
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
    const states = { isUsed: false, isOpen: false, canSignIn: false, use: null, form };

    return {
        key,
        name: key,
        icon: "tunler",
        line: "",
        ...states,
        signedInAs: {},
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

    it("signs in again to the service in use from beside the address", async () => {
        const view = show([service("first", {}), service("second", { isUsed: true, canSignIn: true })], true);

        await view.get("[data-address-sign-in]").trigger("click");

        expect(view.get('[data-tunnel-service="second"]').find("[data-sign-in-form]").exists()).toBe(true);
    });

    it("names the chats a switch ends before it does it, and leaves them when it is cancelled", async () => {
        const view = show([service("first", { isUsed: true }), service("second", { use, question })]);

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
});
