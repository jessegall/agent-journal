// @vitest-environment happy-dom
import { readerPage } from "@shared/listPageTesting";
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { PlanCardData, PlanTasksTabData } from "@generated/types/plans";
import { progressText } from "./planStyles";

vi.mock("@inertiajs/vue3", () => ({
    router: { on: vi.fn(), reload: vi.fn() },
    usePage: () => ({ url: "/plans/12" }),
    useForm: () => reactive({ errors: {}, processing: false, submit: vi.fn() }),
    Link: { template: "<a><slot /></a>" },
}));
vi.mock("@shared/usePageChanges", () => ({ formSendingHooks: () => ({}) }));
vi.mock("@generated/routes/plans", () => ({
    start: ({ plan }: { plan: string }) => ({ url: `/plans/${plan}/start`, method: "post" }),
    plan: { url: ({ plan }: { plan: string }) => `/plans/${plan}` },
}));

const { default: PlanTasksTab } = await import("./pages/plans/partials/PlanTasksTab.vue");

const counts = { finishedTasks: 1, cancelledTasks: 1, totalTasks: 2 };
const card = {
    id: "40",
    number: "12",
    title: "Build the release page",
    type: "build",
    status: "started",
    isFocused: false,
    isReadyToFinish: true,
    phase: "1",
    ...counts,
} as PlanCardData;

describe("counted progress", () => {
    it("words the counts once for every place", () => {
        expect(progressText(counts)).toBe("1 of 2 finished · 1 cancelled · 0 unfinished");
        expect(progressText({ finishedTasks: 0, cancelledTasks: 1, totalTasks: 1 })).toBe(
            "0 of 1 finished · 1 cancelled · 0 unfinished",
        );
        expect(progressText({ finishedTasks: 2, cancelledTasks: 0, totalTasks: 2 })).toBe("2 of 2 finished");
        expect(progressText({ finishedTasks: 0, cancelledTasks: 0, totalTasks: 0 })).toBe("No tasks");
    });

    it("shows the words and a half bar on the plan", () => {
        const places = [
            mount(PlanTasksTab, {
                props: {
                    outline: {
                        reader: readerPage(card.title),
                    card,
                        isInsideResults: true,
                        brief: "",
                        outline: { phases: [], phasesAfter: "0" },
                    } as PlanTasksTabData,
                },
            }),
        ];

        for (const place of places) {
            const bar = place.get('[role="progressbar"]');

            expect(place.text()).toContain("1 of 2 finished · 1 cancelled · 0 unfinished");
            expect(bar.attributes("aria-valuetext")).toBe("1 of 2 finished · 1 cancelled · 0 unfinished");
            expect(bar.get("span").attributes("style")).toContain("width: 50%");
        }
    });

    it("names a started plan with nothing unfinished as ready to finish", () => {
        const reader = mount(PlanTasksTab, {
            props: {
                outline: {
                    reader: readerPage(card.title),
                    card,
                    isInsideResults: true,
                    brief: "",
                    outline: { phases: [], phasesAfter: "0" },
                } as PlanTasksTabData,
            },
        });

        expect(reader.text()).toContain("Ready to finish");
    });
});
