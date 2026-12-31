// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { FindingListData } from "@generated/types/plugins";

vi.mock("@inertiajs/vue3", () => ({ Link: { props: ["href"], template: '<a :href="href"><slot /></a>' } }));

const { default: FindingListLines } = await import("./FindingListLines.vue");

const mark = { code: "inline-note", rule: "Inline note", isListed: true, isNew: false };

const list = {
    rule: { code: "inline-note" },
    open: {
        id: "first",
        path: "src/Order.php",
        marks: [
            { ...mark, id: "first", line: 3, text: "The note trails the code." },
            { ...mark, id: "second", line: 41, text: null },
        ],
    },
} as unknown as FindingListData;

describe("FindingListLines", () => {
    it("puts what the check says of a finding on its line, and only the line number where it says nothing", () => {
        const shown = mount(FindingListLines, { props: { list, code: null, hrefOf: (id: string) => `/at/${id}` } });
        const lines = shown.findAll("[data-finding-list-line]").map((line) => line.text());

        expect(lines).toEqual(["3The note trails the code.", "41"]);
    });
});
