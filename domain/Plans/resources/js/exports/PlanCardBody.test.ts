// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { PlanCardData } from "@generated/types/plans";
import PlanCardBody from "./PlanCardBody.vue";

const card = {
    label: "Plan 4",
    finishedTaskCount: 5,
    taskCount: 8,
    doneLine: "5 tasks done",
    currentTask: "The texts in Portuguese",
    nextTask: "Riders switch reminders off",
} as PlanCardData;

describe("PlanCardBody", () => {
    it("shows how far the plan is as a bar, then what is done, what goes on and what is next", () => {
        const shown = mount(PlanCardBody, { props: { card } });

        expect(shown.get("[role=meter]").attributes("aria-valuenow")).toBe("5");
        expect(shown.get("[data-plan-card-bar]").attributes("style")).toContain("63%");
        expect(shown.get("[data-plan-card-done]").text()).toBe("5 tasks done");
        expect(shown.get("[data-plan-card-current]").text()).toBe("The texts in Portuguese");
        expect(shown.get("[data-plan-card-next]").text()).toBe("Riders switch reminders off");
    });

    it("leaves out what the plan does not have, and shows nothing for a plan without tasks", () => {
        const finished = mount(PlanCardBody, { props: { card: { ...card, currentTask: null, nextTask: null } } });

        expect(finished.findAll("li")).toHaveLength(1);

        const empty = mount(PlanCardBody, { props: { card: { ...card, taskCount: 0 } } });

        expect(empty.find("[role=meter]").exists()).toBe(false);
    });
});
