// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import UpdateBar from "./UpdateBar.vue";
import type { UpdateBarData } from "@/generated/types/core";

const STARTED = "2026-12-15T10:00:00+00:00";

enableAutoUnmount(afterEach);

function bar(values: Partial<UpdateBarData>): UpdateBarData {
    return {
        status: "working",
        headline: "Updating the journal to 2222222",
        detail: "Migrating the database and installing the new code.",
        steps: ["build", "install", "restart"],
        stepNumber: 2,
        stepLabel: "Step 2 of 3, install",
        startedAt: STARTED,
        logAction: null,
        action: null,
        reloadLabel: "Reload to see the update",
        closeLabel: "Hide this notice",
        heartbeatAt: null,
        silentLabel: null,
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
        const view = mount(UpdateBar, { props: { bar: bar({}), isPageOlder: true } });

        expect(view.get("[data-update-elapsed]").text()).toBe("1 min 52 s");

        vi.advanceTimersByTime(3000);
        await view.vm.$nextTick();

        expect(view.get("[data-update-elapsed]").text()).toBe("1 min 55 s");

        const looks = view.findAll("[data-step-bar]").map((step) => step.classes().join(" "));

        expect(new Set(looks.slice(0, 3)).size).toBe(3);
        expect(view.find("[aria-label='Hide this notice']").exists()).toBe(false);
    });

    it("says in place of what it does that no news came for a minute", async () => {
        const update = bar({ heartbeatAt: "2026-12-15T10:01:50+00:00", silentLabel: "No news for a minute" });
        const view = mount(UpdateBar, { props: { bar: update, isPageOlder: true } });

        expect(view.get("[data-update-detail]").text()).toBe(update.detail);

        vi.advanceTimersByTime(60_000);
        await view.vm.$nextTick();

        expect(view.get("[data-update-detail]").text()).toBe("No news for a minute");
    });

    it("offers to load the page anew once an update is done, and not on a page loaded after it", async () => {
        const followed = mount(UpdateBar, { props: { bar: bar({ status: "done" }), isPageOlder: true } });

        await followed.get("[data-update-reload]").trigger("click");

        expect(followed.emitted("reload")).toHaveLength(1);

        const loadedAfter = mount(UpdateBar, { props: { bar: bar({ status: "done" }), isPageOlder: false } });

        expect(loadedAfter.find("[data-update-reload]").exists()).toBe(false);
    });

    it("says that a failed update's bar is closed", async () => {
        const view = mount(UpdateBar, {
            props: { bar: bar({ status: "failed", stepNumber: 0 }), isPageOlder: true },
        });

        await view.get("[aria-label='Hide this notice']").trigger("click");

        expect(view.emitted("close")).toHaveLength(1);
    });
});
