// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import WaitingCommand from "./WaitingCommand.vue";

it("shows the command's line, the waiting line and when it stops working", async () => {
    const part = mount(WaitingCommand, {
        props: {
            line: "Run this in your project's folder:",
            command: "curl -fsSL https://example.test/link.sh | sh",
            showLabel: "Show",
            copyLabel: "Copy",
            copiedLabel: "Copied",
            waitingLabel: "Waiting for you to run the command",
            expiresLabel: "Expires at",
            expiresAt: "2026-12-12T10:44:00Z",
        },
    });
    await flushPromises();

    expect(part.text()).toContain("Run this in your project's folder:");
    expect(part.find("[data-setup-waiting]").text()).toBe("Waiting for you to run the command");
    expect(part.find("[data-setup-expires]").text()).toMatch(/^Expires at \S+/);
});
