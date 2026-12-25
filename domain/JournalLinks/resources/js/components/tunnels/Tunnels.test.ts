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

function service(key: string, changes: Partial<TunnelServiceData>): TunnelServiceData {
    return { key, name: key, line: "", isUsed: false, isOpen: false, canSignIn: false, use: null, form, ...changes };
}

function show(services: TunnelServiceData[], needsSignIn = false) {
    const address = { state: "On", tone: "good" as const, note: "Tunler", since: null, address: "https://a.example" };
    const tunnels: TunnelsData = {
        address: { ...address, isWorking: !needsSignIn, needsSignIn, close: use, open: null },
        services,
        uses: [],
    };

    return mount(defineComponent({ render: () => h(Tunnels, { tunnels }) }));
}

describe("the page Tunnels", () => {
    beforeEach(() => chosen.mockClear());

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
});
