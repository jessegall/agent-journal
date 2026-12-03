// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { InstallationUpdateData } from "@library/CoreTypes";
import InstallationUpdateBar from "./InstallationUpdateBar.vue";

const { usePoll, router } = vi.hoisted(() => ({ usePoll: vi.fn(), router: { reload: vi.fn() } }));
const props = reactive<{ update?: InstallationUpdateData; viewer: { type: string } }>({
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
    usePoll,
    router,
    usePage: () => ({ props }),
    Link: { template: "<a><slot /></a>" },
}));

afterEach(() => {
    vi.useRealTimers();
    sessionStorage.clear();
});

describe("InstallationUpdateBar", () => {
    it("keeps polling through a restart without an error page, and reads at once when the browser is back online", () => {
        props.update = building;
        mount(InstallationUpdateBar);

        const read = usePoll.mock.calls.at(-1)?.[1];
        expect(read.onHttpException()).toBe(false);
        expect(read.onNetworkError()).toBe(false);

        window.dispatchEvent(new Event("online"));
        expect(router.reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["update"] }));
    });

    it("polls only the update and retires a completed notice after ten seconds", async () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(building.startedAt));
        props.update = building;
        const view = mount(InstallationUpdateBar);

        expect(usePoll).toHaveBeenCalledWith(
            10_000, expect.objectContaining({ only: ["update"] }), expect.anything(),
        );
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
});
