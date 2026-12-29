// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { RecordReaderData } from "@generated/types/core";
import type { TunnelIntegrationData } from "@generated/types/journallinks";

const chosen = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", async () => {
    const { standInInertia } = await import("@shared/testing/inertiaPage");
    const { standInForm } = await import("@shared/testing/inertiaForms");

    return standInInertia({ useForm: standInForm([]) });
});

vi.mock("@shared/usePageActions", () => ({
    useHostedActions: () => ({ linkOf: () => undefined, choose: chosen }),
}));

vi.mock("@components/reader/RecordReader.vue", () => ({
    default: defineComponent({ render: (view: never) => h("div", slotsOf(view)) }),
}));

function slotsOf(view: { $slots: Record<string, () => unknown> }): never {
    return [view.$slots.headerActions(), view.$slots.main()] as never;
}

const { default: TunnelIntegration } = await import("./TunnelIntegration.vue");

const flipping = { label: "Turn off" } as TunnelIntegrationData["switch"];

const question = {
    title: "Turn off Tunler?",
    endsLabel: "Stops",
    ends: [{ name: "Spring stock", journal: "Supplier" }],
    stays: [],
    confirm: "Turn off",
    oldAddress: null,
    newAddress: null,
};

const signedIn = {
    service: {
        key: "tunler",
        name: "Tunler",
        icon: "tunler",
        line: "",
        isUsed: true,
        isOpen: true,
        canSignIn: false,
        use: null,
        useQuestion: null,
        state: null,
        opens: null,
        caution: null,
        form: { fields: [], pastedKeyFields: [], storeHref: "/sign-in", keyPicker: null },
        signedInAs: {},
        question: null,
        warning: null,
    },
    isOn: true,
    switch: flipping,
    offQuestion: null,
    state: "In use",
    tone: "good",
    isSignedIn: true,
    username: "smith",
    server: "tunnel.example",
    signedInAt: "2026-12-23T10:00:00Z",
    signedInBy: "Ada",
    keptUntil: null,
    signOut: { label: "Sign out" },
    signOutQuestion: null,
    signOutNote: "Ends at Tunler too",
    tunnelsHref: "/settings/tunnels",
} as unknown as TunnelIntegrationData;

function show(changes: Partial<TunnelIntegrationData> = {}) {
    const service = { ...signedIn, ...changes };

    return mount(TunnelIntegration, { props: { reader: {} as RecordReaderData, service } });
}

describe("a service of tunnels among the integrations", () => {
    beforeEach(() => {
        chosen.mockClear();
        document.body.innerHTML = "";
    });

    it("has the journal use a signed-in service with one press on its button", async () => {
        const use = { label: "Use" } as TunnelIntegrationData["switch"];
        const view = show({ service: { ...signedIn.service, use } });

        await view.get("[data-use-tunnel]").trigger("click");

        expect(chosen).toHaveBeenCalledWith(use);
    });

    it("opens the form only when somebody signs in again, and at once when nobody is signed in", async () => {
        const view = show();

        expect(view.find("[data-sign-in-form]").exists()).toBe(false);

        await view.get("[data-sign-in-again]").trigger("click");

        expect(view.find("[data-sign-in-form]").exists()).toBe(true);
        expect(show({ isSignedIn: false, signOut: null }).find("[data-sign-in-form]").exists()).toBe(true);
    });

    it("turns off at once while nothing uses it, and first asks when chats do", async () => {
        await show().get("[data-service-switch]").trigger("click");

        expect(chosen).toHaveBeenCalledWith(flipping);

        chosen.mockClear();
        await show({ offQuestion: question }).get("[data-service-switch]").trigger("click");

        expect(chosen).not.toHaveBeenCalled();

        document.body.querySelector<HTMLElement>("[data-question-confirm]")?.click();

        expect(chosen).toHaveBeenCalledWith(flipping);
    });

    it("shows only its state and until when the sign-in is kept while it is off", () => {
        const view = show({ isOn: false, state: "Off", keptUntil: "2027-01-23T10:00:00Z" });

        expect(view.get("[data-kept]").text()).toContain("23");
        expect(view.text()).not.toContain("smith");
        expect(view.find("[data-sign-out]").exists()).toBe(false);
    });
});
