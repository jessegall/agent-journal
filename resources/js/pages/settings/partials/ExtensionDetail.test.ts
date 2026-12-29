// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ExtensionDetailData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { on: () => () => undefined },
    usePage: () => ({ props: {}, url: "/" }),
}));

const { default: ExtensionDetail } = await import("./ExtensionDetail.vue");

const detail: ExtensionDetailData = {
    versionTitle: "Version",
    version: "1.0.0",
    from: "From wren",
    addsLabel: "It adds",
    addsSummary: "2 tools for agents",
    adds: [
        {
            name: "Tools for agents",
            what: "Create teams",
            count: 2,
            folded: ["Read teams"],
            moreLabel: "and 1 more",
            fewerLabel: "Show fewer",
        },
    ],
    showLabel: "Show",
    hideLabel: "Hide",
    switch: null,
    actions: { buttons: [], forms: [] },
    notice: null,
    switchWord: "",
    dataTitle: "Its data",
    dataLine: "2 teams, 14 goals",
    sizeLine: "3 MB in 2 tables of its own",
    uninstallName: "Uninstall",
    uninstallLine: "You choose what happens to its data",
    isInstalled: true,
    setup: null,
    run: null,
    listHref: "/settings/extensions",
    goneNotice: null,
    copyLabel: "Copy report",
};

describe("ExtensionDetail", () => {
    it("shows the version and unfolds what it adds", async () => {
        const page = mount(ExtensionDetail, { props: { detail } });

        expect(page.text()).toContain("1.0.0");
        expect(page.text()).not.toContain("Create teams");

        await page.get("button").trigger("click");

        expect(page.text()).toContain("Create teams");
        expect(page.get("button").text()).toBe("Hide");
    });

    it("says what its data is and how much room it takes", () => {
        const page = mount(ExtensionDetail, { props: { detail } });

        expect(page.text()).toContain("2 teams, 14 goals");
        expect(page.text()).toContain("3 MB in 2 tables of its own");
    });

    it("offers to go through its setup again when it has one", () => {
        const words = { heading: "Settings", name: "Setup", line: "Go through its first steps again" };
        const setup = { ...words, buttonLabel: "Set up", href: "/own/setup" };
        const page = mount(ExtensionDetail, { props: { detail: { ...detail, setup } } });

        expect(page.get("[data-extension-setup-row]").text()).toContain("Set up");
    });

    it("folds the names of a long list behind a button", async () => {
        const page = mount(ExtensionDetail, { props: { detail } });

        await page.get("button").trigger("click");

        expect(page.text()).not.toContain("Read teams");

        await page.findAll("button")[1].trigger("click");

        expect(page.text()).toContain("Create teams, Read teams");
    });
});
