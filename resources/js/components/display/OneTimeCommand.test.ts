// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import OneTimeCommand from "./OneTimeCommand.vue";

it("hides the command until Show", async () => {
    const box = mount(OneTimeCommand, { props: { command: "curl x | sh", showLabel: "Show", copyLabel: "Copy", copiedLabel: "Copied" } });

    expect(box.get("[data-command-text]").text()).not.toContain("curl");
    await box.get("[data-command-show]").trigger("click");
    expect(box.get("[data-command-text]").text()).toBe("curl x | sh");
});
