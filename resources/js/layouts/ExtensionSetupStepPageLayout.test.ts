// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import ExtensionSetupStepPageLayout from "./ExtensionSetupStepPageLayout.vue";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: { visit, on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: {}, url: "/" }),
}));

const header = {
    title: "Set up Box Labels",
    stage: 2,
    stageCount: 3,
    skip: { label: "Skip", href: "/skip", dialog: null },
};
const frame = {
    pathLabel: "Extensions",
    pathHref: "/list",
    here: "Set up",
    stepWord: "Step 2 of 3",
    laterLabel: "Later",
};
const layout = {
    title: "Your first box",
    line: "A box holds things.",
    back: { label: "Back", href: "/one", dialog: null },
    primary: { label: "Next", href: "/three", dialog: null },
    options: [],
    isCentred: false,
    isWide: false,
    isFinished: false,
};

describe("a step of an extension's setup", () => {
    beforeEach(() => visit.mockClear());

    it("shows its name, its step and the way to leave it for later, and goes on", async () => {
        const view = mount(ExtensionSetupStepPageLayout, { props: { header, layout, frame } });

        expect(view.text()).toContain("Set up Box Labels");
        expect(view.text()).toContain("Step 2 of 3");
        expect(view.get("[data-setup-skip]").text()).toBe("Later");
        expect(view.findAll("[data-step-bar]")).toHaveLength(header.stageCount);

        await view.get("[data-setup-action]").trigger("click");

        expect(visit).toHaveBeenCalledWith("/three", expect.anything());
    });

    it("leaves sending to the page on a step with a form", async () => {
        const form = { ...layout, primary: { label: "Next", href: null, dialog: null } };
        const view = mount(ExtensionSetupStepPageLayout, { props: { header, layout: form, frame, isForm: true } });

        await view.get("[data-extension-setup-step]").trigger("submit");

        expect(view.emitted("primary")).toHaveLength(1);
        expect(visit).not.toHaveBeenCalled();
    });
});
