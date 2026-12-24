// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import { versionReloader } from "@/framework/versionReloader";
import AppUpdateBar from "./AppUpdateBar.vue";
import type { UpdateBarData } from "@/generated/types/core";

const props = reactive<{ updateBar: UpdateBarData | null; health: object | null }>({ updateBar: null, health: null });
const poll = { start: vi.fn(), stop: vi.fn() };

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props }),
    usePoll: () => poll,
}));

function bar(status: UpdateBarData["status"]): UpdateBarData {
    return {
        status,
        headline: status === "done" ? "Updated to 2222222" : "Updating to 2222222",
        detail: null,
        steps: ["build", "install", "restart"],
        stepNumber: 1,
        stepLabel: null,
        startedAt: null,
        logAction: null,
        action: null,
        reloadLabel: "Reload",
        closeLabel: "Hide",
    };
}

describe("the update bar above every page", () => {
    beforeEach(() => {
        poll.start.mockClear();
        poll.stop.mockClear();
        props.updateBar = null;
    });

    it("shows nothing and reads nothing while no update shows", () => {
        const shown = mount(AppUpdateBar);

        expect(shown.find("[data-app-update-bar]").exists()).toBe(false);
        expect(poll.start).not.toHaveBeenCalled();
    });

    it("leaves its place to an alert on the journal's health, unless it still works", async () => {
        props.health = { alerts: [{ measure: "memory" }], near: [], solved: null, href: "/settings/health" };
        props.updateBar = bar("done");

        const shown = mount(AppUpdateBar);

        expect(shown.find("[data-app-update-bar]").exists()).toBe(false);

        props.updateBar = bar("working");
        await nextTick();

        expect(shown.find("[data-app-update-bar]").exists()).toBe(true);

        props.health = null;
    });

    it("offers to reload the page in place of the update while typed text keeps it from being loaded anew", async () => {
        props.updateBar = bar("working");
        versionReloader.isWaiting.value = true;

        const reload = vi.spyOn(versionReloader, "reload").mockImplementation(() => undefined);
        const shown = mount(AppUpdateBar);

        await shown.get("[data-reload-notice] button").trigger("click");

        expect(shown.find("[data-app-update-bar]").exists()).toBe(false);
        expect(reload).toHaveBeenCalledOnce();

        versionReloader.isWaiting.value = false;
    });

    it("stays closed until the update says something else", async () => {
        props.updateBar = bar("done");

        const shown = mount(AppUpdateBar);

        await shown.get("[aria-label='Hide']").trigger("click");

        expect(shown.find("[data-app-update-bar]").exists()).toBe(false);

        props.updateBar = bar("working");
        await nextTick();

        expect(shown.find("[data-app-update-bar]").exists()).toBe(true);
    });

    it("loads the page anew from the bar of a finished update", async () => {
        props.updateBar = bar("working");

        const reload = vi.spyOn(versionReloader, "reload").mockImplementation(() => undefined);
        const shown = mount(AppUpdateBar);
        reload.mockClear();

        props.updateBar = bar("done");
        await shown.vm.$nextTick();

        await shown.get("[data-update-reload]").trigger("click");

        expect(reload).toHaveBeenCalledOnce();
    });

    it("offers it also after an update too quick to be seen working, and not on a page loaded after it", async () => {
        const before = mount(AppUpdateBar);

        props.updateBar = bar("done");
        await before.vm.$nextTick();

        expect(before.find("[data-update-reload]").exists()).toBe(true);
        expect(mount(AppUpdateBar).find("[data-update-reload]").exists()).toBe(false);
    });

    it("reads the update again while it works, and stops once it finished", async () => {
        props.updateBar = bar("working");

        const shown = mount(AppUpdateBar);

        expect(shown.find("[data-app-update-bar]").exists()).toBe(true);
        expect(poll.start).toHaveBeenCalledTimes(1);

        props.updateBar = bar("done");
        await shown.vm.$nextTick();

        expect(poll.stop).toHaveBeenCalled();
    });
});
