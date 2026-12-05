// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { InstallationUpdateData } from "@shared/CoreTypes";
import InstallationUpdateBar from "./InstallationUpdateBar.vue";

const props = reactive<{ update?: InstallationUpdateData; isUpdateInvalid: boolean; viewer: { type: string } }>({
    isUpdateInvalid: false,
    viewer: { type: "owner" },
});
const building = {
    commit: "669e948b",
    subject: "Install the next release",
    step: "building",
    startedAt: "2026-12-03T12:00:00Z",
    changedAt: "2026-12-03T12:00:00Z",
    installedCommit: "2f1c0a99",
} satisfies InstallationUpdateData;

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        props: {
            get update() {
                return { isAvailable: props.update !== undefined, current: props.update, isInvalid: props.isUpdateInvalid };
            },
            viewer: props.viewer,
        },
    }),
    Link: { template: "<a><slot /></a>" },
}));

afterEach(() => {
    vi.useRealTimers();
    sessionStorage.clear();
    props.isUpdateInvalid = false;
});

describe("InstallationUpdateBar", () => {
    it("shows the live update and retires the completed notice", async () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(building.startedAt));
        props.update = building;
        const view = mount(InstallationUpdateBar);

        expect(view.findAll("[data-step-bar]")).toHaveLength(3);

        props.update = { ...building, step: "done" };
        await view.vm.$nextTick();
        expect(view.get("[data-update-bar]").attributes("data-update-bar")).toBe("done");

        await vi.advanceTimersByTimeAsync(10_000);
        expect(view.find("[data-update-bar]").exists()).toBe(false);
        view.unmount();
    });

    it("hides a failed commit without suppressing a later failure", async () => {
        props.update = { ...building, step: "failed-building" };
        const view = mount(InstallationUpdateBar);

        await view.get('button[aria-label="Hide this notice"]').trigger("click");
        expect(view.find("[data-update-bar]").exists()).toBe(false);

        props.update = { ...building, step: "failed-installing", commit: "next-commit" };
        await view.vm.$nextTick();
        expect(view.get("[data-update-bar]").attributes("data-update-bar")).toBe("failed-installing");
        view.unmount();
    });

    it("shows a notice for an invalid updater status", () => {
        props.update = undefined;
        props.isUpdateInvalid = true;
        const view = mount(InstallationUpdateBar);

        expect(view.get("[data-update-bar]").attributes("data-update-bar")).toBe("invalid");
        view.unmount();
    });
});
