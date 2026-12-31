// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { h } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { PluginRunReviewData } from "@generated/types/plugins";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, router: {} }));

const { default: FindingTabs } = await import("./FindingTabs.vue");
const { default: FindingReview } = await import("./FindingReview.vue");

const review: PluginRunReviewData = {
    id: "review-1",
    label: { label: "Running", tone: "busy" },
    state: "running",
    agent: "Sabine",
    model: "Large",
    time: "5 min",
    at: "2026-12-24T10:00:00Z",
    summary: null,
    remarks: [],
    chatHref: null,
    stopHref: "/actions/stop",
};

function mounted(shownReview: PluginRunReviewData | null, stop = vi.fn()) {
    return mount(FindingTabs, {
        props: { review: shownReview },
        attachTo: document.body,
        slots: {
            default: "<p data-findings>Four findings</p>",
            review: ({ review }: { review: PluginRunReviewData }) =>
                h(FindingReview, { review, pending: false, onStop: stop }),
        },
    });
}

describe("FindingTabs", () => {
    it("shows only the findings without a review and opens a new review beside them", async () => {
        const shown = mounted(null);

        expect(shown.find("[data-findings]").exists()).toBe(true);
        expect(shown.find('[role="tab"]').exists()).toBe(false);

        await shown.setProps({ review });

        expect(shown.get('[role="tab"][aria-selected="true"]').text()).toBe("Review");
        expect(shown.get("[data-findings]").isVisible()).toBe(false);
    });

    it("opens with the findings and stops the review from its tab", async () => {
        const stop = vi.fn();
        const shown = mounted(review, stop);

        expect(shown.get('[role="tab"][aria-selected="true"]').text()).toBe("Findings");

        await shown.get("[data-finding-review-stop]").trigger("click");

        expect(stop.mock.calls).toEqual([["/actions/stop"]]);
    });
});
