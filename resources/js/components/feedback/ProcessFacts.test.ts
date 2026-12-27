// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ProcessFacts from "./ProcessFacts.vue";

const ENDED = {
    id: "one",
    state: { words: "Passed", tone: "done", runningSince: null, elapsedMs: null, progress: null },
    facts: "Test · #213 · Ada",
    memory: { words: "1.2 GB", source: "Most at one moment" },
};

function lineOf(process: object, isInList: boolean) {
    return mount(ProcessFacts, { props: { process, isInList } as never });
}

it("puts the memory between how far the process is and what it is", () => {
    const line = lineOf(ENDED, false);

    expect(line.text().replace(/\s+/g, " ")).toMatch(/1\.2 GB · ?Test · #213 · Ada$/);
    expect(line.find("[data-process-memory]").element.closest(".max-sm\\:hidden")).toBeNull();
});

it("leaves the memory out of a list on a phone, and everywhere when nobody knows it", () => {
    const inList = lineOf(ENDED, true);
    const unknown = lineOf({ ...ENDED, memory: null }, true);

    expect(inList.find("[data-process-memory]").element.closest(".max-sm\\:hidden")).not.toBeNull();
    expect(unknown.find("[data-process-memory]").exists()).toBe(false);
});
