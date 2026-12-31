// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ExtensionDetailData } from "@/generated/types/core";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { reload, on: () => () => undefined },
    usePage: () => ({ props: {}, url: "/" }),
}));

const { default: ExtensionDetail } = await import("./ExtensionDetail.vue");

const detail: ExtensionDetailData = {
    frame: {
        backLabel: "Extensions",
        backHref: "/settings/extensions",
        name: "Recipes",
        icon: "plug",
        line: null,
        repository: "tasty-tools/recipes",
        repositoryHref: "https://github.com/tasty-tools/recipes",
        isAtGithub: true,
        detailsTitle: "Details",
        details: [],
        version: "1.2.0",
        fitText: null,
        isFitting: true,
    },
    switch: null,
    actions: { buttons: [], forms: [] },
    notice: null,
    switchWord: null,
    openHref: "/recipes",
    openLabel: "Open",
    installedLine: "Installed just now",
    dataTitle: "Its data",
    dataLine: "38 recipes, 1 MB",
    uninstallName: "Uninstall",
    uninstallLine: "Keep its data or delete it",
    isInstalled: true,
    setup: null,
    run: null,
    listHref: "/settings/extensions",
    goneNotice: null,
    copyLabel: "Copy report",
    newLine: null,
    update: null,
    lookNow: null,
};

describe("ExtensionDetail", () => {
    it("shows the way into it and what its data is", () => {
        const page = mount(ExtensionDetail, { props: { detail, extensionFetch: null } });

        expect(page.text()).toContain("Open");
        expect(page.text()).toContain("Installed just now");
        expect(page.text()).toContain("38 recipes, 1 MB");
    });

    it("offers to go through its setup again when it has one", () => {
        const words = { heading: "Settings", name: "Setup", line: "Go through its first steps again" };
        const setup = { ...words, buttonLabel: "Set up", href: "/own/setup" };
        const page = mount(ExtensionDetail, { props: { detail: { ...detail, setup }, extensionFetch: null } });

        expect(page.get("[data-extension-setup-row]").text()).toContain("Set up");
    });
});
