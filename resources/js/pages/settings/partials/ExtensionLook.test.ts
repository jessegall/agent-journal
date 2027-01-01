// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ExtensionInstallData, ExtensionLookData } from "@/generated/types/core";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit, on: () => () => undefined },
    useForm: (data: object) => ({ ...data, processing: false, post: vi.fn() }),
    usePage: () => ({ props: {}, url: "/" }),
}));

const { shownToasts } = await import("@shared/toasts");
const { default: ExtensionLook } = await import("./ExtensionLook.vue");

const look: ExtensionLookData = {
    frame: {
        backLabel: "Extensions",
        backHref: "/settings/extensions",
        name: "Recipes",
        icon: "plug",
        line: "Keep your recipes",
        repository: "tasty-tools/recipes",
        repositoryHref: "https://github.com/tasty-tools/recipes",
        isAtGithub: true,
        detailsTitle: "Details",
        details: [
            { label: "License", value: "MIT", count: null, href: null, linkLabel: null, texts: [] },
            {
                label: "Told to agents",
                value: "",
                count: 1,
                href: null,
                linkLabel: null,
                texts: [{ name: "Cooking units", text: "Weigh in grams" }],
            },
        ],
        version: "1.2.0",
        fitText: "Fits your Journal",
        isFitting: true,
    },
    pictures: [],
    previousLabel: "Previous",
    nextLabel: "Next",
    doesTitle: "What it does",
    does: ["Plans what you eat"],
    changesTitle: "What it changes",
    changes: ["6 pages"],
    missingTitle: "What is missing",
    refusals: [],
    checkAgainLabel: "Check again",
    nothingInstalled: "Nothing is installed",
    fetchUrl: "/fetch",
    link: "https://github.com/tasty-tools/recipes",
    warning: "Can see and change everything in this Journal",
    openLabel: "Open",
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

const props = { look, extensionInstall, extensionFetch: null };

describe("ExtensionLook", () => {
    it("shows what it is, what it does and changes, with the details folded", async () => {
        const page = mount(ExtensionLook, { props });

        expect(page.text()).toContain("tasty-tools/recipes");
        expect(page.text()).toContain("Plans what you eat");
        expect(page.text()).toContain("6 pages");
        expect(page.text()).not.toContain("MIT");

        await page.get("[data-extension-details] button").trigger("click");

        expect(page.text()).toContain("MIT");
        expect(page.text()).not.toContain("Weigh in grams");

        const text = page
            .findAll("[data-extension-details] button")
            .find((button) => button.text() === "Cooking units");

        await text?.trigger("click");

        expect(page.text()).toContain("Weigh in grams");
    });

    it("shows the screenshots and opens one large", async () => {
        const picture = (name: string) => ({
            src: `/pictures/${name}`,
            width: 800,
            height: 500,
            place: name,
            label: name,
            caption: name,
        });
        const pictures = [picture("Cookbook"), picture("Week")];
        const page = mount(ExtensionLook, {
            props: { ...props, look: { ...look, pictures } },
            attachTo: document.body,
        });

        expect(page.findAll("[data-extension-pictures] img")).toHaveLength(2);
        expect(document.querySelector("[data-extension-viewer]")).toBeNull();

        await page.get('[aria-label="Week"]').trigger("click");

        expect(document.querySelector("[data-extension-viewer]")?.textContent).toContain("Week");
        page.unmount();
    });

    it("says so and goes to the list once a stop is done", async () => {
        const page = mount(ExtensionLook, { props });

        await page.setProps({
            extensionInstall: { ...extensionInstall, stoppedNotice: "Stopped. Everything is as it was" },
        });

        expect(shownToasts.value.at(-1)?.text).toBe("Stopped. Everything is as it was");
        expect(visit).toHaveBeenCalledWith("/settings/extensions");
    });

    it("lists what is missing in place of what it does", () => {
        const refusals = ["Remove replaces/.", "Needs Box labels, which is not installed."];
        const page = mount(ExtensionLook, { props: { ...props, look: { ...look, refusals } } });

        expect(page.findAll("[data-extension-refusals] [data-settings-item]")).toHaveLength(2);
        expect(page.text()).not.toContain("Plans what you eat");
        expect(page.text()).toContain("Check again");
    });
});
