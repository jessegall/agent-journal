// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AddressSettingsData, TunnelAccessData } from "@generated/types/journallinks";
import type { SubmittedForm } from "@shared/testing/inertiaForms";
import AddressSettings from "./AddressSettings.vue";

const submitted: SubmittedForm[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () => {
    const { standInInertia } = await import("@shared/testing/inertiaPage");
    const { standInForm } = await import("@shared/testing/inertiaForms");

    return standInInertia({ useForm: standInForm(submitted) });
});

const access: TunnelAccessData = {
    service: "Tunler",
    href: "/journal-tunnels/tunler",
    hasServer: true,
    server: "tunler.example",
    hasKey: true,
    keyHint: "Account key",
    isRefused: false,
    picker: null,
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
    access,
};

function show(changes: Partial<AddressSettingsData> = {}) {
    return mount(AddressSettings, { props: { settingsBlock: { ...settings, ...changes } } });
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
        const view = show({ state: "not-public", chosen: "off", access: null, address: "http://localhost" });

        expect(view.get("[data-address-state]").text()).toBe("Not public");
        expect(view.find("[data-copy-button]").exists()).toBe(false);
        expect(view.find("[data-tunnel-key]").exists()).toBe(false);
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

    it("sends a typed key on Enter and once", async () => {
        const view = show();
        const field = view.get("[data-tunnel-key] input");

        expect(field.attributes("type")).toBe("password");
        expect(field.attributes("placeholder")).toBe("Saved");

        await field.setValue("typed-key");
        await field.trigger("keydown", { key: "Enter" });
        await flushPromises();

        expect(submitted.map((form) => form.url)).toEqual(["/journal-tunnels/tunler"]);
    });

    it("sends nothing for a key field that was only visited", async () => {
        await show().get("[data-tunnel-key] input").trigger("focusout");

        expect(submitted).toEqual([]);
    });

    it("says at the field that the service refused the key", () => {
        const view = show({ state: "refused", access: { ...access, isRefused: true } });

        expect(view.get("[data-tunnel-key]").text()).toContain("Refused by Tunler");
        expect(view.get("[data-tunnel-key] input").attributes("placeholder")).toBeUndefined();
    });

    it("shows no server for a service without one", () => {
        const ngrok = { ...access, service: "ngrok", hasServer: false };

        expect(show({ chosen: "ngrok", access: ngrok }).find("[data-tunnel-server]").exists()).toBe(false);
    });
});
