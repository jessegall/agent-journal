// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import SetupStep from "./SetupStep.vue";

const post = vi.hoisted(() => vi.fn());

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit } }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 3,
    stepKey: "welcome",
    setupTitle: "Welcome",
    position: 1,
    stepCount: 2,
    dismissLabel: "Not right now",
};
const step = { cursor, title: "Hello", line: "A line", actionLabel: "Go on" };

describe("a setup step", () => {
    it("shows the step and hands its action to the page", async () => {
        const view = mount(SetupStep, { props: step });

        expect(view.get("[data-setup-title]").text()).toBe(cursor.setupTitle);
        await view.get("[data-setup-action]").trigger("click");

        expect(view.emitted("act")).toHaveLength(1);
    });

    it("sets the setup aside on the revision it shows", async () => {
        const view = mount(SetupStep, { props: step });

        await view.get("[data-setup-dismiss]").trigger("click");

        expect(post).toHaveBeenCalledWith(expect.stringContaining(cursor.runId), { revision: cursor.revision });
    });

    it("opens the step the run moved to while the page was open", async () => {
        const view = mount(SetupStep, { props: step });

        await view.setProps({ cursor: { ...cursor, stepKey: "projects-connected", revision: 4 } });

        expect(visit).toHaveBeenCalledWith(expect.stringContaining(cursor.runId));
    });
});
