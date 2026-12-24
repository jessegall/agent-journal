// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { PluginRunReviewData } from "@generated/types/plugins";

vi.mock("@inertiajs/vue3", () => ({ Link: { props: ["href"], template: '<a :href="href"><slot /></a>' } }));

const { default: FindingReview } = await import("./FindingReview.vue");

const review: PluginRunReviewData = {
    id: "review",
    state: "running",
    label: { label: "Running", tone: "busy" },
    agent: "Noor",
    model: "Large",
    time: "15 min",
    at: "2026-12-24T10:00:00Z",
    summary: null,
    remarks: [],
    stopHref: "/actions/stop",
    chatHref: "/chats/1",
};

describe("FindingReview", () => {
    it("shows who reviews and stops it", async () => {
        const shown = mount(FindingReview, { props: { review, pending: false } });

        expect(shown.text()).toContain("Noor · Large");

        await shown.get("[data-finding-review-stop]").trigger("click");

        expect(shown.emitted("stop")).toEqual([["/actions/stop"]]);
    });

    it("lists the remarks with their lines, and a remark on a whole file without one", () => {
        const given: PluginRunReviewData = {
            ...review,
            state: "given",
            summary: "One cause.",
            stopHref: null,
            remarks: [
                { path: "src/Order.php", line: 8, text: "Asks each time.", weight: "high" },
                { path: "src/Basket.php", line: 0, text: "Two jobs.", weight: "low" },
            ],
        };

        const shown = mount(FindingReview, { props: { review: given, pending: false } });
        const remarks = shown.findAll("[data-finding-remark]").map((remark) => remark.text());

        expect(remarks[0]).toContain("src/Order.php:8");
        expect(remarks[1]).not.toContain(":0");
        expect(shown.find("[data-finding-review-stop]").exists()).toBe(false);
        expect(shown.get("[data-finding-review-summary]").text()).toBe("One cause.");
    });
});
