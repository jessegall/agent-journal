// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { PlanCardData } from "@generated/types/plans";
import PlanCardBody from "./PlanCardBody.vue";

const card = {
    label: "Plan 4",
    progress: {
        done: 5,
        testing: 0,
        total: 8,
        doneLine: "5 tasks done",
        testingLine: "0 in testing",
    },
    currentTask: "The texts in Portuguese",
    nextTask: "Riders switch reminders off",
} as PlanCardData;

describe("PlanCardBody", () => {
    it("shows how far the plan is as a bar, then what is done, what goes on and what is next", () => {
        const shown = mount(PlanCardBody, { props: { card } });

        expect(shown.get("[role=meter]").attributes("aria-valuenow")).toBe("5");
        expect(shown.get("[data-plan-progress-done]").attributes("style")).toContain("63%");
        expect(shown.get("[data-plan-progress-done-count]").text()).toBe("5 tasks done");
        expect(shown.get("[data-plan-card-current]").text()).toBe("The texts in Portuguese");
        expect(shown.get("[data-plan-card-next]").text()).toBe("Riders switch reminders off");
    });

    it("leaves out what the plan does not have, and shows nothing for a plan without tasks", () => {
        const finished = mount(PlanCardBody, { props: { card: { ...card, currentTask: null, nextTask: null } } });

        expect(finished.findAll("li")).toHaveLength(1);

        const empty = mount(PlanCardBody, { props: { card: { ...card, progress: { ...card.progress, total: 0 } } } });

        expect(empty.find("[role=meter]").exists()).toBe(false);
    });

    it("adds a lighter segment in testing and fills it when the task is done", async () => {
        const shown = mount(PlanCardBody, { props: { card } });
        const done = shown.get("[data-plan-progress-done]");
        const testing = shown.get("[data-plan-progress-testing]");
        const meter = shown.get("[role=meter]");

        expect(shown.find("[data-plan-progress-testing-count]").exists()).toBe(false);

        await shown.setProps({
            card: { ...card, progress: { ...card.progress, testing: 1, testingLine: "1 in testing" } },
        });
        expect(meter.attributes("aria-valuenow")).toBe("6");
        expect(done.attributes("style")).toContain("63%");
        expect(testing.attributes("style")).toContain("12%");
        expect(testing.classes()).toContain("opacity-45");
        expect(shown.get("[data-plan-progress-testing-count]").text()).toBe("1 in testing");

        await shown.setProps({ card: { ...card, progress: { ...card.progress, done: 6, doneLine: "6 tasks done" } } });
        expect(meter.attributes("aria-valuenow")).toBe("6");
        expect(done.attributes("style")).toContain("75%");
        expect(testing.attributes("style")).toContain("0%");
        expect(shown.find("[data-plan-progress-testing-count]").exists()).toBe(false);
    });
});
