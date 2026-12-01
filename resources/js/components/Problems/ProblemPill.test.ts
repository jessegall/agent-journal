// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ProblemSummaryData } from "@/types/generated";
import ProblemPill from "./ProblemPill.vue";

function summary(extra: Partial<ProblemSummaryData> = {}): ProblemSummaryData {
    return {
        errors: 0,
        warnings: 0,
        fixing: 0,
        fixingLabel: null,
        ...extra,
    } as ProblemSummaryData;
}

function pill(props: { summary: ProblemSummaryData; pulse?: string; notice?: string }) {
    return mount(ProblemPill, {
        props: { pulse: "", notice: "", ping: false, ...props },
    });
}

describe("the Problems pill", () => {
    it("shows its mark and the open count, its severities in words in its label", () => {
        const view = pill({ summary: summary({ errors: 5, warnings: 4 }) });
        const button = view.get("[data-problem-pill]");

        expect(button.text()).toBe("9");
        expect(button.attributes("aria-label")).toBe("9 · 5 errors, 4 warnings. Open Problems");
        expect(view.html()).toContain("text-danger");
    });

    it("floats over the page from a wrapper of its own, taking no room in the layout", () => {
        const view = pill({ summary: summary({ warnings: 1 }) });

        expect(view.get("[data-problem-pill]").element.parentElement?.classList.contains("absolute")).toBe(true);
    });

    it("names the repair while it waits, and the fix for its pulse", () => {
        const fixing = pill({
            summary: summary({ fixing: 1, fixingLabel: "Fixing build-2…" }),
        }).get("[data-problem-pill]");
        const fixed = pill({
            summary: summary(),
            pulse: "Fixed · build-2 runs 6.2.0 now",
        }).get("[data-problem-pill]");

        expect(fixing.attributes("aria-label")).toBe("Fixing build-2…. Open Problems");
        expect(fixed.text()).toBe("Fixed");
        expect(fixed.attributes("aria-label")).toBe("Fixed · build-2 runs 6.2.0 now. Open Problems");
    });

    it("is not there with nothing open, fixing or pulsing, and announces politely", () => {
        const view = pill({ summary: summary(), notice: "New problem" });

        expect(view.find("[data-problem-pill]").exists()).toBe(false);
        expect(view.find('[aria-live="polite"]').text()).toBe("New problem");
    });
});
