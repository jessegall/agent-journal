// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { PlanCardData } from "@generated/types/plans";
import { dateTime } from "@shared/format";
import PlanCardBody from "./PlanCardBody.vue";

const card = {
    label: "Plan 4",
    progress: {
        done: 5,
        testing: 0,
        total: 8,
        line: "5 done · 8",
    },
    currentTask: "The texts in Portuguese",
    nextTask: "Riders switch reminders off",
} as PlanCardData;

describe("PlanCardBody", () => {
    it("shows how far the plan is as a bar, then what is done, what goes on and what is next", () => {
        const shown = mount(PlanCardBody, { props: { card } });

        expect(shown.get("[role=meter]").attributes("aria-valuenow")).toBe("5");
        expect(shown.get("[data-plan-progress-done]").attributes("style")).toContain("63%");
        expect(shown.get("[data-plan-progress-line]").text()).toBe("5 done · 8");
        expect(shown.get("[data-plan-card-current]").text()).toBe("The texts in Portuguese");
        expect(shown.get("[data-plan-card-next]").text()).toBe("Riders switch reminders off");
    });

    it("leaves out what the plan does not have, and shows nothing for a plan without tasks", () => {
        const finished = mount(PlanCardBody, { props: { card: { ...card, currentTask: null, nextTask: null } } });

        expect(finished.findAll("li")).toHaveLength(1);

        const empty = mount(PlanCardBody, { props: { card: { ...card, progress: { ...card.progress, total: 0 } } } });

        expect(empty.find("[role=meter]").exists()).toBe(false);
    });

    it("adds a segment for what is in testing and fills it when the task is done", async () => {
        const shown = mount(PlanCardBody, { props: { card } });
        const done = shown.get("[data-plan-progress-done]");
        const testing = shown.get("[data-plan-progress-testing]");
        const meter = shown.get("[role=meter]");

        expect(shown.get("[data-plan-progress-line]").text()).toBe("5 done · 8");

        await shown.setProps({
            card: { ...card, progress: { ...card.progress, testing: 1, line: "5 done · 1 testing · 8" } },
        });
        expect(meter.attributes("aria-valuenow")).toBe("6");
        expect(done.attributes("style")).toContain("63%");
        expect(testing.attributes("style")).toContain("12%");
        expect(shown.get("[data-plan-progress-line]").text()).toBe("5 done · 1 testing · 8");
        expect(meter.attributes("aria-valuetext")).toBe("5 done · 1 testing · 8");

        await shown.setProps({ card: { ...card, progress: { ...card.progress, done: 6, line: "6 done · 8" } } });
        expect(meter.attributes("aria-valuenow")).toBe("6");
        expect(done.attributes("style")).toContain("75%");
        expect(testing.attributes("style")).toContain("0%");
        expect(shown.get("[data-plan-progress-line]").text()).toBe("6 done · 8");
    });

    it("says whose yes approved the plan, when it was given and links what it was about", () => {
        const approvedAt = "2026-12-29T21:40:00+01:00";
        const yes = {
            label: "Approved ahead by Robin",
            approvedAt,
            recordLabel: "with",
            title: "Ticket 36",
            href: "/t/36",
        };
        const shown = mount(PlanCardBody, {
            props: { card: { ...card, yes: { ...yes, withdrawnAt: null, takenBackLabel: "Taken back" } } },
        });

        expect(shown.get("[data-plan-card-yes]").text()).toContain(`Approved ahead by Robin · ${dateTime(approvedAt)}`);
        expect(shown.get("[data-plan-card-yes]").text()).toContain("with Ticket 36");
        expect(shown.get("[data-plan-card-yes] a").attributes("href")).toBe("/t/36");
        expect(shown.find("[data-plan-card-taken-back]").exists()).toBe(false);
    });
});
