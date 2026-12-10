// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import SetupStepPageLayout from "./SetupStepPageLayout.vue";

const post = vi.hoisted(() => vi.fn());

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit }, usePage: () => ({ flash: {} }) }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 3,
    stepKey: "welcome",
    setupTitle: "Welcome",
    stage: null,
    stageCount: 4,
    isLast: false,
    dismissLabel: "Skip",
};
const layout = {
    title: "Hello",
    line: "A line",
    primary: { label: "Go on", choice: null },
    options: [],
    isCentred: false,
    isWide: false,
};
const step = { cursor, layout };

describe("a setup step", () => {
    it("shows the step and hands an action without a choice to the page", async () => {
        const view = mount(SetupStepPageLayout, { props: step });

        expect(view.get("[data-setup-title]").text()).toBe(cursor.setupTitle);
        await view.get("[data-setup-action]").trigger("click");

        expect(view.emitted("act")).toHaveLength(1);
    });

    it("sets the setup aside on the revision it shows", async () => {
        const view = mount(SetupStepPageLayout, { props: step });

        await view.get("[data-setup-dismiss]").trigger("click");

        expect(post).toHaveBeenCalledWith(expect.stringContaining(cursor.runId), { revision: cursor.revision });
    });

    it("shows the stage dots and Back on a step of a stage", async () => {
        const back = { label: "Back", choice: "back" };
        const view = mount(SetupStepPageLayout, { props: { cursor: { ...cursor, stage: 2 }, layout: { ...layout, back } } });

        expect(view.findAll("[data-step-bar]")).toHaveLength(cursor.stageCount);
        await view.get("[data-setup-back]").trigger("click");

        expect(visit).toHaveBeenCalledWith(
            expect.stringContaining("back"),
            expect.objectContaining({ method: "post", data: { revision: cursor.revision } }),
        );
    });

    it("offers a card per option, each making its choice", async () => {
        const option = { choice: "repository", icon: "github" as const, title: "GitHub repository", line: "Cloned here." };
        const view = mount(SetupStepPageLayout, { props: { cursor, layout: { ...layout, options: [option] } } });

        await view.get('[data-setup-option="repository"]').trigger("click");

        expect(post).toHaveBeenCalledWith(expect.stringContaining("repository"), { revision: cursor.revision });
    });

    it("leaves the dots and the Skip button off the last step", () => {
        const view = mount(SetupStepPageLayout, { props: { ...step, cursor: { ...cursor, isLast: true } } });

        expect(view.find("[data-setup-dots]").exists()).toBe(false);
        expect(view.find("[data-setup-dismiss]").exists()).toBe(false);
    });

    it("opens the step the run moved to while the page was open", async () => {
        const view = mount(SetupStepPageLayout, { props: step });

        await view.setProps({ cursor: { ...cursor, stepKey: "projects-connected", revision: 4 } });

        expect(visit).toHaveBeenCalledWith(expect.stringContaining(cursor.runId), { replace: true, preserveErrors: true });
    });

    it("stays on the step when only the revision of the run moved", async () => {
        visit.mockClear();
        const view = mount(SetupStepPageLayout, { props: step });

        await view.setProps({ cursor: { ...cursor, revision: 4 } });

        expect(visit).not.toHaveBeenCalled();
    });
});
