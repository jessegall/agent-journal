// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { PageActionData } from "@generated/types/core";
import MachineRequestLine from "./MachineRequestLine.vue";

const APPROVE = { label: "Connect machine", method: "post", href: "/settings/machines/line" } as PageActionData;

describe("machine request details", () => {
    it("shows the machine name, allowance, words and approval action", () => {
        const request = {
            name: "Tower",
            words: ["apple", "bridge", "cloud", "dream"],
            from: "192.168.1.5",
            allowed: "3 at once",
            approve: APPROVE,
        };
        const line = mount(MachineRequestLine, {
            props: { request },
            global: { stubs: { PageActionButton: true } },
        });

        expect(line.text()).toContain("Tower");
        expect(line.text()).toContain("3 at once");
        expect(line.findAll("[data-code]").map((word) => word.text())).toEqual(request.words);
        expect(line.findComponent({ name: "PageActionButton" }).props("action")).toEqual(APPROVE);
    });
});
