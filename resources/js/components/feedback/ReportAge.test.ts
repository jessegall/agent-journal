// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ReportAge from "./ReportAge.vue";

function reportAged(minutes: number) {
    return mount(ReportAge, { props: { reportedAt: new Date(Date.now() - minutes * 60_000).toISOString() } });
}

it("says nothing of a report of the last hour", () => {
    expect(reportAged(30).find("[data-last-report]").exists()).toBe(false);
});

it("says how long ago an older report came", () => {
    expect(reportAged(150).find("[data-last-report]").text()).toContain("3");
});
