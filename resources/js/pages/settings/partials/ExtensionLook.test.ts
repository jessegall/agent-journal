// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ExtensionInstallData, ExtensionLookData } from "@/generated/types/core";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit, on: () => () => undefined },
    usePage: () => ({ props: {}, url: "/" }),
}));

const { shownToasts } = await import("@shared/toasts");
const { default: ExtensionLook } = await import("./ExtensionLook.vue");

const look: ExtensionLookData = {
    backLabel: "Extensions",
    backHref: "/settings/extensions",
    facts: [{ label: "Version", value: "1.0.0" }],
    readAs: null,
    connectHref: null,
    connectLabel: "Connect another account",
    fitsLabel: "Fits your Journal",
    fitsText: "Yes",
    refusals: [],
    addsTitle: "What it adds",
    adds: [{ name: "Tools for agents", what: "Create teams", count: 1, folded: [], moreLabel: "", fewerLabel: "" }],
    textsTitle: "Tells every agent: 0 texts",
    texts: [],
    menuTitle: "Your menu",
    menu: [
        { label: "Tasks", isNew: false, startsBlock: false },
        { label: "Teams", isNew: true, startsBlock: true },
    ],
    newLabel: "New",
    menuNote: null,
    noteTitle: "It runs inside Journal",
    noteText: "Install it only if you trust github.com/wren.",
    cancelLabel: "Cancel",
    installedLabel: "Installed",
    copyLabel: "Copy report",
};

const extensionInstall: ExtensionInstallData = {
    install: null,
    forms: [],
    run: null,
    installedHref: null,
    opensSetup: false,
    notYet: null,
    stoppedNotice: null,
};

describe("ExtensionLook", () => {
    it("shows the facts, what it adds, the new menu rows and who to trust", () => {
        const page = mount(ExtensionLook, { props: { look, extensionInstall } });

        expect(page.text()).toContain("1.0.0");
        expect(page.text()).toContain("Create teams");
        const rows = page.findAll("li").map((row) => row.text());

        expect(rows).toEqual(["Tasks", "TeamsNew"]);
        expect(page.text()).toContain("github.com/wren");
    });

    it("says so and goes to the list once a stop is done", async () => {
        const page = mount(ExtensionLook, { props: { look, extensionInstall } });

        await page.setProps({
            extensionInstall: { ...extensionInstall, stoppedNotice: "Stopped. Everything is as it was" },
        });

        expect(shownToasts.value.at(-1)?.text).toBe("Stopped. Everything is as it was");
        expect(visit).toHaveBeenCalledWith("/settings/extensions");
    });

    it("lists every reason why it does not fit", () => {
        const refusals = ["Remove replaces/.", "Needs Box labels, which is not installed."];
        const page = mount(ExtensionLook, {
            props: { look: { ...look, fitsText: null, refusals }, extensionInstall },
        });

        expect(page.findAll("[data-extension-refusals] li")).toHaveLength(2);
    });
});
