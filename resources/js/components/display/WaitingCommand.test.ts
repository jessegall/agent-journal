// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import WaitingCommand from "./WaitingCommand.vue";

const COMMAND = {
    line: "Run this in your project's folder:",
    command: "curl -fsSL https://example.test/link.sh | sh",
    copyLabel: "Copy",
    copiedLabel: "Copied",
    waitingLabel: "Waiting for you to run the command",
    expiresLabel: "Expires at",
    expiresAt: "2026-12-12T10:44:00Z",
};

afterEach(() => {
    vi.useRealTimers();
});

it("shows the command's line, the waiting line and when it stops working", async () => {
    const part = mount(WaitingCommand, { props: COMMAND });
    await flushPromises();

    expect(part.text()).toContain("Run this in your project's folder:");
    expect(part.find("[data-setup-waiting]").text()).toBe("Waiting for you to run the command");
    expect(part.find("[data-setup-expires]").text()).toMatch(/^Expires at \S+/);
});

it("says once that the command ran out, also after it got a new one", async () => {
    vi.useFakeTimers({ now: new Date("2026-12-12T10:34:00Z") });
    const part = mount(WaitingCommand, { props: COMMAND });

    vi.advanceTimersByTime(5 * 60_000);
    await part.setProps({ expiresAt: "2026-12-12T10:49:00Z" });
    vi.advanceTimersByTime(6 * 60_000);
    expect(part.emitted("expire")).toBeUndefined();

    vi.advanceTimersByTime(5 * 60_000);
    expect(part.emitted("expire")).toHaveLength(1);
});
