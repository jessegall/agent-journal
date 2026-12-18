// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import UpdateBar from "./UpdateBar.vue";
import type { UpdateBarData } from "@/generated/types/core";

const STARTED = "2026-12-15T10:00:00+00:00";

function bar(values: Partial<UpdateBarData>): UpdateBarData {
    return {
        status: "working",
        headline: "Updating the journal to 2222222",
        detail: "Migrating the database and installing the new code.",
        steps: ["build", "install", "restart"],
        stepNumber: 2,
        stepLabel: "Step 2 of 3, install",
        startedAt: STARTED,
        logHref: null,
        logLabel: "Read the updater's log",
        doneNote: "Reloaded on the new version",
        closeLabel: "Hide this notice",
        ...values,
    };
}

describe("update bar", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date("2026-12-15T10:01:52+00:00"));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it("counts the time since the update started, and marks the steps done, current and ahead", async () => {
        const view = mount(UpdateBar, { props: { bar: bar({}) } });

        expect(view.get("[data-update-elapsed]").text()).toBe("1 min 52 s");

        vi.advanceTimersByTime(3000);
        await view.vm.$nextTick();

        expect(view.get("[data-update-elapsed]").text()).toBe("1 min 55 s");

        const classes = view.findAll("[data-step-bar]").map((step) => step.classes());

        expect(classes[0]).toContain("bg-current");
        expect(classes[1]).toContain("opacity-50");
        expect(classes[2]).toContain("bg-border-2");
        expect(view.find("[aria-label='Hide this notice']").exists()).toBe(false);
    });

    it("hides a failed update's bar when it is closed", async () => {
        const view = mount(UpdateBar, {
            props: { bar: bar({ status: "failed", stepNumber: 0, logHref: "/settings/updates" }) },
        });

        expect(view.text()).toContain("Read the updater's log");

        await view.get("[aria-label='Hide this notice']").trigger("click");

        expect(view.find("[data-update-bar]").exists()).toBe(false);
    });
});
