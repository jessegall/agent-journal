// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { dateTime, dayTime } from "@shared/format";
import { shell } from "@shared/testing/shellTesting";
import type { ReaderFieldData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    usePage: () => ({ props: { shell } }),
}));

const { default: ReaderField } = await import("./ReaderField.vue");

function fieldWith(value: string, traits: Partial<ReaderFieldData> = {}) {
    const field = { label: "Status", value, isCopyable: false, isTime: false, ...traits };

    return mount(ReaderField, { props: { field } });
}

describe("ReaderField", () => {
    it("offers to copy only a value to use elsewhere", () => {
        const plain = fieldWith("open");
        const copyable = fieldWith("journal", { label: "Run", isCopyable: true });

        expect(plain.get("dd").text()).toBe("open");
        expect(plain.find("button").exists()).toBe(false);
        expect(copyable.get("dt").text()).toBe("Run");
        expect(copyable.get("code").text()).toBe("journal");
        expect(copyable.find("button").exists()).toBe(true);
    });

    it("links a value to the page it names", () => {
        const link = fieldWith("Ada", { label: "Who has it", href: "/agents/1" }).get("a");

        expect(link.text()).toBe("Ada");
        expect(link.attributes("href")).toBe("/agents/1");
    });

    it("shows a time in the viewer's own time zone", () => {
        const due = "2026-12-24T09:00:00+00:00";

        expect(fieldWith(due, { isTime: true }).get("dd").text()).toBe(dateTime(due));
    });

    it("shows a day and time in the viewer's own time zone", () => {
        const updated = "2026-12-24T09:00:00+00:00";

        expect(fieldWith(updated, { isDayTime: true }).get("dd").text()).toBe(dayTime(updated, new Date()));
    });
});
