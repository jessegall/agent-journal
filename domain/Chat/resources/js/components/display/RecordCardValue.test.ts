// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import RecordCardValue from "./RecordCardValue.vue";

describe("RecordCardValue", () => {
    afterEach(() => {
        vi.useRealTimers();
    });

    it("counts a running time on in whole seconds and leaves an ended one still", async () => {
        vi.useFakeTimers();

        const running = mount(RecordCardValue, {
            props: {
                value: {
                    text: null,
                    elapsedMs: null,
                    runningSince: new Date(Date.now() - 41_500).toISOString(),
                    phrase: null,
                    tone: "quiet",
                    progress: null,
                    processId: null,
                    isWaitingForViewer: false,
                    memory: null,
                },
            },
        });
        const ended = mount(RecordCardValue, {
            props: {
                value: {
                    text: null,
                    elapsedMs: 41_500,
                    runningSince: null,
                    phrase: null,
                    tone: "quiet",
                    progress: null,
                    processId: null,
                    isWaitingForViewer: false,
                    memory: null,
                },
            },
        });

        expect(running.text()).toBe("41 s");

        await vi.advanceTimersByTimeAsync(2000);

        expect([running.text(), ended.text()]).toEqual(["43 s", "41 s"]);
    });

    it("shows a value written out as it is", () => {
        const shown = mount(RecordCardValue, {
            props: {
                value: {
                    text: "12 of 30",
                    elapsedMs: null,
                    runningSince: null,
                    phrase: null,
                    tone: "quiet",
                    progress: null,
                    processId: null,
                    isWaitingForViewer: false,
                    memory: null,
                },
            },
        });

        expect(shown.text()).toBe("12 of 30");
    });

    it("counts minutes with their seconds, which a narrow card leaves out", async () => {
        vi.useFakeTimers();

        const running = mount(RecordCardValue, {
            props: {
                value: {
                    text: null,
                    elapsedMs: null,
                    runningSince: new Date(Date.now() - 59_000).toISOString(),
                    phrase: "Running · :time",
                    tone: "quiet",
                    progress: null,
                    processId: null,
                    isWaitingForViewer: false,
                    memory: null,
                },
            },
        });

        expect(running.text()).toBe("Running · 59 s");

        await vi.advanceTimersByTimeAsync(2000);

        expect(running.get("span > span").text()).toBe("Running · 1 min 1 s");
        expect(running.get("[data-record-card-value-narrow]").text()).toBe("Running · 1 min");
    });

    it("shows how far a process is as a bar, with its running time before it", () => {
        const running = mount(RecordCardValue, {
            props: {
                value: {
                    text: null,
                    elapsedMs: null,
                    runningSince: new Date(Date.now() - 74_000).toISOString(),
                    phrase: "Running · :time",
                    tone: "busy",
                    progress: { percentage: 10, step: 2 },
                    processId: null,
                    isWaitingForViewer: false,
                    memory: null,
                },
            },
        });

        expect(running.text()).toBe("Step 2 · 1 min 14 s 10%");
    });

    it("names the memory of a process only where it is shown whole", () => {
        const value = {
            text: null,
            elapsedMs: null,
            runningSince: new Date(Date.now() - 74_000).toISOString(),
            phrase: "Running · :time",
            tone: "busy" as const,
            progress: { percentage: 10, step: 2 },
            processId: null,
            isWaitingForViewer: false,
            memory: { words: "340 MB", source: "Most at one moment" },
        };

        expect(mount(RecordCardValue, { props: { value } }).text()).not.toContain("340 MB");
        expect(mount(RecordCardValue, { props: { value, isWhole: true } }).text()).toContain("340 MB");
    });
});
