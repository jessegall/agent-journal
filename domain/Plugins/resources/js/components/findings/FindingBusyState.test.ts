// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, test } from "vitest";
import type { PluginRunPageData } from "@generated/types/plugins";
import FindingBusyState from "./FindingBusyState.vue";

type Shown = Pick<PluginRunPageData, "progress" | "filesLabel" | "stage" | "copyPercentage"> & {
    state: "queued" | "running";
};

function stateOf({ state, ...shown }: Shown) {
    const run = {
        ...shown,
        outcome: { state, reason: state === "queued" ? "Reading files" : null, label: "Waiting" },
        times: { queuedAt: "", startedAt: null, endedAt: null },
    };

    return mount(FindingBusyState, { props: { run: run as unknown as PluginRunPageData } });
}

test("a scan that waits for its folder shows how much of it was read, and nothing before that is known", () => {
    const reading = stateOf({ state: "queued", progress: null, filesLabel: null, stage: null, copyPercentage: 40 });

    expect(reading.text()).toContain("Reading files · 40%");
    expect(reading.get("[role=progressbar]").attributes("aria-valuenow")).toBe("40");
    expect(
        stateOf({ state: "queued", progress: null, filesLabel: null, stage: null, copyPercentage: null })
            .find("[role=progressbar]")
            .exists(),
    ).toBe(false);
});

test("a scan that runs shows how many files it judges and how far it is, never a count of files done", () => {
    const scanning = stateOf({
        state: "running",
        progress: { checked: 2140, total: 9963 },
        filesLabel: "9,963 changed files",
        copyPercentage: null,
        stage: null,
    });

    expect(scanning.get("[role=progressbar]").attributes("aria-valuenow")).toBe("21");
    expect(scanning.text()).toContain("9,963 changed files · 21%");
    expect(scanning.text()).not.toContain("2,140");
});

test("a scan that runs says what it does with the files and never that it is at none", () => {
    const reading = stateOf({
        state: "running",
        progress: { checked: 0, total: 9963 },
        filesLabel: "9,963 files",
        stage: null,
        copyPercentage: null,
    });
    const judging = stateOf({
        state: "running",
        progress: { checked: 9963, total: 9963 },
        filesLabel: "9,963 files",
        stage: "Judging",
        copyPercentage: null,
    });

    expect(reading.text()).not.toContain("0%");
    expect(judging.text()).toContain("Judging");
});
