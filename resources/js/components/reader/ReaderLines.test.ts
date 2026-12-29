// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { PageActionData } from "@/generated/types/core";
import { dateTime } from "@shared/format";
import { hosted } from "@shared/testing/pageActionHost";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: () => undefined, on: () => () => undefined },
}));

const { default: ReaderLines } = await import("./ReaderLines.vue");

const review: PageActionData = {
    label: "Review",
    icon: null,
    href: null,
    dialog: { key: "changes", recordId: null, component: null },
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "get",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    adds: null,
    key: "changes",
};

describe("ReaderLines", () => {
    it("draws each line with its value at the end, and a line without one alone", () => {
        const view = mount(ReaderLines, { props: { lines: [{ text: "Started", note: "10:00" }, { text: "Done" }] } });
        const items = view.findAll("li");

        expect(items[0]?.text()).toBe("Started10:00");
        expect(items[1]?.find("[data-line-value]").exists()).toBe(false);
    });

    it("draws the line under a line's text", () => {
        const view = mount(ReaderLines, { props: { lines: [{ text: "Today, 12:40", line: "Tested" }] } });

        expect(view.get("[data-line-under]").text()).toBe("Tested");
    });

    it("says how long ago the moment of a line was, with its date and time on a rest", () => {
        const time = new Date(Date.now() - 5 * 60_000).toISOString();
        const under = mount(ReaderLines, { props: { lines: [{ text: "Handed in", time }] } }).get("[data-line-under]");

        expect(under.text()).toBe("5 min ago");
        expect(under.attributes("title")).toBe(dateTime(time));
    });

    it("links a line about a record to it, and leaves another line plain", () => {
        const lines = [{ text: "rg", line: "rg · search-tools", href: "/records/1" }, { text: "Version 1" }];
        const items = mount(ReaderLines, { props: { lines } }).findAll("li");

        expect(items[0]?.get("a").attributes("href")).toBe("/records/1");
        expect(items[1]?.find("a").exists()).toBe(false);
    });

    it("draws the action of a line as a button beside it", () => {
        const view = mount(hosted(ReaderLines), {
            props: { lines: [{ text: "Ada", note: "Writing now", action: review }] },
        });

        expect(view.get("li button").text()).toBe("Review");
    });
});
