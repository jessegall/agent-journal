// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ProcessProgressBar from "./ProcessProgressBar.vue";

describe("ProcessProgressBar", () => {
    it("shows the percentage as a bar and as a number, for a screen reader too", () => {
        const bar = mount(ProcessProgressBar, { props: { progress: { percentage: 45, step: 1 }, note: "1 min 14 s" } });

        expect(bar.text()).toBe("1 min 14 s 45%");
        expect(bar.get("[data-process-progress-bar]").attributes("style")).toContain("width: 45%");
        expect(bar.get("[role=progressbar]").attributes("aria-valuenow")).toBe("45");
        expect(bar.findAll("[data-process-progress-done]")).toHaveLength(0);
    });

    it.each([
        [2, 1],
        [4, 3],
        [9, 3],
    ])("gives step %i a part for itself, after %i that are done", (step, done) => {
        const bar = mount(ProcessProgressBar, { props: { progress: { percentage: 10, step }, note: "" } });

        expect(bar.findAll("[data-process-progress-done]")).toHaveLength(done);
        expect(bar.find("[data-process-progress-note]").exists()).toBe(false);
    });
});
