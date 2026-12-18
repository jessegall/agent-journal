// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import AppUpdateBar from "./AppUpdateBar.vue";
import type { UpdateBarData } from "@/generated/types/core";

const props = reactive<{ updateBar: UpdateBarData | null }>({ updateBar: null });
const poll = { start: vi.fn(), stop: vi.fn() };

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props }),
    usePoll: () => poll,
}));

function bar(status: UpdateBarData["status"]): UpdateBarData {
    return {
        status,
        headline: "Updating",
        detail: null,
        steps: ["build", "install", "restart"],
        stepNumber: 1,
        stepLabel: null,
        startedAt: null,
        logHref: null,
        logLabel: "Log",
        doneNote: "Reloaded",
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
