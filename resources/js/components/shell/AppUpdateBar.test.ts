// @vitest-environment happy-dom
import { configureLive, router } from "@inertiajs/core";
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import { versionReloader } from "@/framework/versionReloader";
import AppUpdateBar from "./AppUpdateBar.vue";
import type { UpdateBarData } from "@/generated/types/core";

const props = reactive<{ updateBar: UpdateBarData | null; health: object | null }>({ updateBar: null, health: null });
const usePoll = vi.fn(() => ({ start: vi.fn(), stop: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props }),
    usePoll: () => usePoll(),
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
        heartbeatAt: null,
        silentLabel: null,
    };
}

describe("the update bar above every page", () => {
    beforeEach(() => {
        usePoll.mockClear();
        sessionStorage.clear();
        props.updateBar = null;
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it("shows nothing and reads nothing while no update shows", () => {
        const shown = mount(AppUpdateBar);

        expect(shown.find("[data-app-update-bar]").exists()).toBe(false);
        expect(usePoll).not.toHaveBeenCalled();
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

    it("offers to reload the page in place of the update while something unsaved keeps it from being loaded anew", async () => {
        props.updateBar = bar("working");
        versionReloader.unsaved.value = true;

        const reload = vi.spyOn(versionReloader, "reload").mockImplementation(() => undefined);
        const shown = mount(AppUpdateBar);

        expect(shown.get("[data-reload-notice]").text()).toBe("Journal updatedReload");

        await shown.get("[data-reload-notice] button").trigger("click");

        expect(shown.find("[data-app-update-bar]").exists()).toBe(false);
        expect(reload).toHaveBeenCalledOnce();

        versionReloader.unsaved.value = false;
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

        expect(reload).toHaveBeenCalledOnce();

        await shown.get("[data-update-reload]").trigger("click");

        expect(reload).toHaveBeenCalledTimes(2);
    });

    it("offers it also after an update too quick to be seen working, and not on a page loaded after it", async () => {
        const before = mount(AppUpdateBar);

        props.updateBar = bar("done");
        await before.vm.$nextTick();

        expect(before.find("[data-update-reload]").exists()).toBe(true);
        expect(mount(AppUpdateBar).find("[data-update-reload]").exists()).toBe(false);
    });

    it("reads update steps on events and reads the result once after the server reconnects", async () => {
        vi.useFakeTimers();
        let reportConnection = (_connected: boolean): void => {};
        let updateChanged = (_payload: unknown): void => {};

        props.updateBar = bar("working");
        let serverBar = props.updateBar;
        const reload = vi.spyOn(router, "reload").mockImplementation(() => {
            props.updateBar = serverBar;
        });

        router.init({
            initialPage: {
                component: "Settings",
                url: "/settings",
                props: { updateBar: props.updateBar, errors: {} },
                version: null,
                rememberedState: {},
                rescuedProps: [],
                flash: {},
                liveProps: {
                    updateBar: { listeners: [{ channel: { name: "update", type: "private" }, events: ["changed"] }] },
                },
            },
            resolveComponent: () => AppUpdateBar,
            swapComponent: async () => {},
        });
        configureLive({
            pauseWhenHidden: false,
            transport: {
                subscribe: (_channel, _event, handler) => {
                    updateChanged = handler;
                    return () => {};
                },
                onStatusChange: (listener) => {
                    reportConnection = listener;
                    return () => {};
                },
            },
        });

        const shown = mount(AppUpdateBar);
        reportConnection(true);
        await vi.advanceTimersByTimeAsync(120_000);

        expect(reload).not.toHaveBeenCalled();

        for (const stepNumber of [2, 3]) {
            serverBar = { ...serverBar, stepNumber };
            updateChanged({});
            await vi.advanceTimersByTimeAsync(120_000);
            expect(props.updateBar?.stepNumber).toBe(stepNumber);
        }

        reportConnection(false);
        serverBar = bar("done");
        await vi.advanceTimersByTimeAsync(240_000);
        expect(reload).toHaveBeenCalledTimes(2);
        expect(props.updateBar?.status).toBe("working");

        reportConnection(true);
        await vi.advanceTimersByTimeAsync(1000);

        expect(reload.mock.calls).toEqual(Array(3).fill([{ only: ["updateBar"], preserveErrors: true }]));
        expect(props.updateBar?.status).toBe("done");
        expect(shown.find("[data-update-reload]").exists()).toBe(true);
        expect(usePoll).not.toHaveBeenCalled();
    });
});
