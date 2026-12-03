// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";

describe("OneTimeCommand", () => {
    it("keeps the command out of the DOM until Show is chosen", async () => {
        const codeLine = "issue-once-token-example";
        const view = mount(OneTimeCommand, {
            props: {
                codeLine,
                expiresAt: "2026-12-03T14:23:00Z",
            },
        });

        expect(view.html()).not.toContain(codeLine);
        await view.get("[data-show-command]").trigger("click");
        expect(view.get("[data-one-time-command-line]").text()).toBe(codeLine);
        await view.get("[data-show-command]").trigger("click");
        expect(view.get("[data-one-time-command-line]").text()).not.toBe(codeLine);
    });
});
