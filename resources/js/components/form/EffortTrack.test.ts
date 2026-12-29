// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import EffortTrack from "./EffortTrack.vue";

const steps = [
    { key: "medium", label: "Medium" },
    { key: "high", label: "High" },
    { key: "xhigh", label: "Extra high" },
];

function trackAt(effort: string) {
    return mount(EffortTrack, { props: { label: "Effort", steps, modelValue: effort } });
}

async function dragOver(track: ReturnType<typeof trackAt>, step: number): Promise<void> {
    const input = track.get("input");

    (input.element as HTMLInputElement).value = String(step);

    await input.trigger("input");
}

describe("EffortTrack", () => {
    it("chooses only the step a drag is released on, and shows each one it passes", async () => {
        const track = trackAt("xhigh");

        await dragOver(track, 1);

        expect(track.text()).toContain("High");
        expect(track.emitted("update:modelValue")).toBeUndefined();

        await dragOver(track, 0);
        await track.get("input").trigger("change");

        expect(track.emitted("update:modelValue")).toEqual([["medium"]]);
    });

    it("shows what is chosen elsewhere after a drag that ended where it began", async () => {
        const track = trackAt("xhigh");

        await dragOver(track, 1);
        await dragOver(track, 2);
        await track.setProps({ modelValue: "medium" });

        expect(track.text()).toContain("Medium");
    });
});
