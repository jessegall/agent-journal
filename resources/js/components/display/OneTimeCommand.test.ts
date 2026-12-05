// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";

describe("OneTimeCommand", () => {
    it("shows the command as it is, with no button to hide it", () => {
        const codeLine = "issue-once-token-example";
        const view = mount(OneTimeCommand, {
            props: {
                codeLine,
                expiresAt: "2026-12-03T14:23:00Z",
            },
        });

        expect(view.get("[data-one-time-command-line]").text()).toBe(codeLine);
        expect(view.find("[data-show-command]").exists()).toBe(false);
    });
});
