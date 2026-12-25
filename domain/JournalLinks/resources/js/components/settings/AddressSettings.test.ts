// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AddressSettingsData, TunnelSignInData } from "@generated/types/journallinks";
import type { SubmittedForm } from "@shared/testing/inertiaForms";
import AddressSettings from "./AddressSettings.vue";

const submitted: SubmittedForm[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () => {
    const { standInInertia } = await import("@shared/testing/inertiaPage");
    const { standInForm } = await import("@shared/testing/inertiaForms");

    return standInInertia({ useForm: standInForm(submitted) });
});

const signIn: TunnelSignInData = {
    service: "Tunler",
    whose: "tunler.example",
    refusal: null,
    form: {
        fields: [
            {
                name: "server",
                label: "Server",
                type: "text",
                note: null,
                laterStep: null,
            },
            {
                name: "secret",
                label: "Secret",
                type: "key",
                note: null,
                laterStep: null,
            },
        ],
        pastedKeyFields: [],
        storeHref: "/journal-tunnels/tunler/sign-in",
        keyPicker: null,
    },
};

const settings: AddressSettingsData = {
    address: "https://journal-abc.tunler.example",
    state: "open",
    changedAt: new Date().toISOString(),
    isTemporary: false,
    chosen: "tunler",
    choices: [
        { value: "off", label: "Off", href: "/actions/close" },
        { value: "tunler", label: "Tunler", href: "/actions/tunler" },
        { value: "ngrok", label: "ngrok", href: "/actions/ngrok" },
    ],
    signIn,
};

function show(changes: Partial<AddressSettingsData> = {}) {
    return mount(AddressSettings, {
        props: { settingsBlock: { ...settings, ...changes } },
    });
}

describe("the address of the journal", () => {
    beforeEach(() => {
        submitted.length = 0;
    });

    it("shows an open tunnel with its address to copy, and since when", () => {
        const view = show();

        expect(view.get("[data-address]").text()).toBe(settings.address);
        expect(view.get("[data-address-state]").text()).toMatch(/^Open · since \d/);
        expect(view.find("[data-copy-button]").exists()).toBe(true);
        expect(view.find("[data-setting-changed]").exists()).toBe(true);
    });

    it("warns for a service that gives another address at each start", () => {
        expect(show({ isTemporary: true }).get("[data-address-state]").text()).toBe(
            "Open · New address after every restart",
        );
    });

    it("shows the own address without a tunnel and nothing to fill in", () => {
        const view = show({
            state: "not-public",
            chosen: "off",
            signIn: null,
            address: "http://localhost",
        });

        expect(view.get("[data-address-state]").text()).toBe("Not public");
        expect(view.find("[data-copy-button]").exists()).toBe(false);
        expect(view.find("[data-sign-in-form]").exists()).toBe(false);
    });

    it("closes the tunnel with Off", async () => {
        await show().get('[data-segment="off"]').trigger("click");

        expect(submitted[0].url).toBe("/actions/close");
    });

    it("opens a tunnel that broke off again", async () => {
        const view = show({ state: "stopped" });

        await view.get("[data-open-again]").trigger("click");

        expect(submitted[0].url).toBe("/actions/tunler");
    });

    it("signs in again with a form that opens in place", async () => {
        const view = show();

        expect(view.find("[data-sign-in-form]").exists()).toBe(false);

        await view.get("[data-sign-in-again]").trigger("click");

        expect(view.find("[data-sign-in-form]").exists()).toBe(true);

        await view.get("[data-sign-in-cancel]").trigger("click");

        expect(view.find("[data-sign-in-form]").exists()).toBe(false);
    });

    it("shows the form at once while nobody signed in", () => {
        const view = show({
            state: "sign-in-needed",
            signIn: { ...signIn, whose: null },
        });

        expect(view.find("[data-sign-in-form]").exists()).toBe(true);
        expect(view.find("[data-sign-in-cancel]").exists()).toBe(false);
    });

    it("says that the service refused the sign-in", () => {
        expect(
            show({
                signIn: { ...signIn, refusal: "Refused by Tunler" },
            }).text(),
        ).toContain("Refused by Tunler");
    });
});
