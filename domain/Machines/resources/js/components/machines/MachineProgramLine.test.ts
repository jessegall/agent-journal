// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { PageActionData } from "@generated/types/core";
import MachineProgramLine from "./MachineProgramLine.vue";

const RETRY = { label: "Try again", method: "post", href: "/retry" } as PageActionData;

describe("machine program status", () => {
    it("shows a pending program without a retry action", () => {
        const line = mount(MachineProgramLine, {
            props: { program: { text: "Getting the program", retry: null } },
        });

        expect(line.text()).toContain("Getting the program");
        expect(line.find("[data-command-pending]").exists()).toBe(true);
    });

    it("shows the retry action after a failed program request", () => {
        const line = mount(MachineProgramLine, {
            props: { program: { text: "Couldn’t get the program", retry: RETRY } },
            global: { stubs: { PageActionButton: true } },
        });

        expect(line.text()).toContain("Couldn’t get the program");
        expect(line.findComponent({ name: "PageActionButton" }).props("action")).toEqual(RETRY);
    });
});
