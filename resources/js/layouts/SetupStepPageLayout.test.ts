// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import SetupStepPageLayout from "./SetupStepPageLayout.vue";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router: { visit },
    Link: { template: "<a><slot /></a>" },
}));

const header = { title: "Journal setup", stage: 2, stageCount: 6 };
const layout = {
    title: "Nice to meet you, Ada",
    line: "What's your email address?",
    back: { label: "Back", href: "/setup/name", dialog: null },
    primary: { label: "Continue", href: null, dialog: null },
    options: [],
    isCentred: false,
    isWide: false,
    isFinished: false,
};

describe("the setup frame", () => {
    beforeEach(() => visit.mockClear());

    it("draws the bar with its dots, the heading and both buttons", async () => {
        const view = mount(SetupStepPageLayout, {
            props: { header, layout },
            global: { stubs: { transition: false } },
        });

        expect(view.get("[data-setup-title]").text()).toBe(header.title);
        expect(view.findAll("[data-step-bar]")).toHaveLength(header.stageCount);
        await view.get("[data-setup-back]").trigger("click");
        await view.get("[data-setup-action]").trigger("click");

        expect(visit).toHaveBeenCalledWith("/setup/name", expect.anything());
        expect(view.emitted("primary")).toHaveLength(1);
    });

    it("submits a form page from its primary button and leaves the dots off a page outside the stages", async () => {
        const view = mount(SetupStepPageLayout, {
            props: { header: { ...header, stage: null }, layout, isForm: true },
            global: { stubs: { transition: false } },
        });

        expect(view.get("[data-setup-action]").attributes("type")).toBe("submit");
        await view.get("form[data-setup-body]").trigger("submit");

        expect(view.emitted("primary")).toHaveLength(1);
        expect(view.find("[data-setup-dots]").exists()).toBe(false);
    });

    it("holds Back and shows the spinner while the page is pending, and leaves an empty line out", () => {
        const view = mount(SetupStepPageLayout, {
            props: { header, layout: { ...layout, line: "" }, isPending: true, pendingLabel: "Creating your account" },
            global: { stubs: { transition: false } },
        });

        expect(view.get("[data-setup-back]").attributes("disabled")).toBeDefined();
        expect(view.get("[data-setup-action]").attributes("aria-busy")).toBe("true");
        expect(view.get("[data-setup-heading]").find("p").exists()).toBe(false);
    });

    it("goes to the address of a card that has one and hands the page any other", async () => {
        const options = [
            {
                choice: "github",
                icon: "github" as const,
                title: "GitHub",
                line: "",
                href: "/setup/github",
                dialog: null,
            },
            { choice: "command", icon: "folder" as const, title: "Command", line: "", href: null, dialog: null },
        ];
        const view = mount(SetupStepPageLayout, {
            props: { header, layout: { ...layout, options } },
            global: { stubs: { transition: false } },
        });

        await view.get("[data-setup-option='github']").trigger("click");
        await view.get("[data-setup-option='command']").trigger("click");

        expect(visit).toHaveBeenCalledWith("/setup/github", { data: {} });
        expect(view.emitted("option")).toEqual([[options[1]]]);
    });

    it("offers the skip of a setup that can be skipped", () => {
        const skip = { label: "Skip", href: "/setups/welcome?change=skip", dialog: null };
        const view = mount(SetupStepPageLayout, {
            props: { header: { ...header, skip }, layout },
            global: { stubs: { transition: false } },
        });

        expect(view.get("[data-setup-skip]").text()).toBe("Skip");
    });

    it("puts the leading buttons before the gap and slides in from the left for an earlier stage", () => {
        const view = mount(SetupStepPageLayout, {
            props: { header: { ...header, stage: 1 }, layout },
            slots: { leading: "<button data-leading>Copy</button>" },
        });

        const bar = view.get("[data-setup-actions]").element;
        const leading = view.get("[data-leading]").element;
        const gap = bar.querySelector("span.flex-1");

        expect(Array.from(bar.children).indexOf(leading)).toBeLessThan(
            Array.from(bar.children).indexOf(gap as Element),
        );
        expect(view.findComponent({ name: "Transition" }).props("name")).toBe("slide-back");
    });
});
