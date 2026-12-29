// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { PhaseViewData } from "@generated/types/plans";
import PhaseProgress from "./PhaseProgress.vue";

function phase(title: string, isCurrent = false): PhaseViewData {
    const progress = { done: 1, testing: 0, total: 2, doneLine: "1 of 2 done", testingLine: "" };

    return { label: title, title, progress, progressLine: "1 of 2 done", isCurrent } as unknown as PhaseViewData;
}

describe("PhaseProgress", () => {
    const phases = [phase("Gather the notes"), phase("Write the pages", true), phase("Publish")];

    it("numbers the phases and names the running one whole", () => {
        const view = mount(PhaseProgress, { props: { phases } });

        expect(view.findAll("button").map((part) => part.text())).toEqual(["1", "2", "3"]);
        expect(view.get("[data-phase-shown]").text()).toContain("Write the pages");
    });

    it("names the phase you point at, and the running one again once you leave", async () => {
        const view = mount(PhaseProgress, { props: { phases } });

        await view.findAll("button")[2]!.trigger("pointerenter");
        expect(view.get("[data-phase-shown]").text()).toContain("Publish");

        await view.get("button").element.parentElement?.dispatchEvent(new Event("pointerleave"));
        await view.vm.$nextTick();
        expect(view.get("[data-phase-shown]").text()).toContain("Write the pages");
    });

    it("keeps the name of the phase you touched", async () => {
        const view = mount(PhaseProgress, { props: { phases } });

        await view.findAll("button")[0]!.trigger("click");

        expect(view.get("[data-phase-shown]").text()).toContain("Gather the notes");
    });
});
