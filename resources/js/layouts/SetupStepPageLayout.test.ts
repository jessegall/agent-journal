// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import SetupStepPageLayout from "./SetupStepPageLayout.vue";
import { SLIDE_BACK_FLASH } from "./setupSlide";

const page = vi.hoisted(() => ({ flash: {} as Record<string, unknown> }));

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

const header = { title: "Journal setup", stage: 2, stageCount: 6 };
const layout = {
    title: "Nice to meet you, Ada",
    line: "What's your email address?",
    back: { label: "Back", choice: null },
    primary: { label: "Continue", choice: null },
    options: [],
    isCentred: false,
    isWide: false,
};

describe("the setup frame", () => {
    it("draws the bar with its dots, the heading and both buttons", async () => {
        const view = mount(SetupStepPageLayout, {
            props: { header, layout },
            global: { stubs: { transition: false } },
        });

        expect(view.get("[data-setup-title]").text()).toBe(header.title);
        expect(view.findAll("[data-step-bar]")).toHaveLength(header.stageCount);
        await view.get("[data-setup-back]").trigger("click");
        await view.get("[data-setup-action]").trigger("click");

        expect(view.emitted("back")).toHaveLength(1);
        expect(view.emitted("primary")).toHaveLength(1);
    });

    it("submits a form page from its primary button and leaves the dots off a page outside the stages", async () => {
        const view = mount(SetupStepPageLayout, {
            props: { header: { ...header, stage: null }, layout, isForm: true },
            global: { stubs: { transition: false } },
        });

        expect(view.get("[data-setup-action]").attributes("type")).toBe("submit");
        await view.get("form[data-setup-column]").trigger("submit");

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

    it("puts the leading buttons before the gap and slides in from the left after a Back", () => {
        page.flash = SLIDE_BACK_FLASH;
        const view = mount(SetupStepPageLayout, {
            props: { header, layout },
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
