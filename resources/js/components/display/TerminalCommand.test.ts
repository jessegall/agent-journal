// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import TerminalCommand from "./TerminalCommand.vue";

const props = { command: "curl x | sh" };

it("shows the whole command, never masked or cut", () => {
    const long = `curl -fsSL https://journal.test/link/${"a".repeat(120)} | sh`;
    const box = mount(TerminalCommand, { props: { ...props, command: long } });

    expect(box.get("[data-command-text]").text()).toBe(long);
    expect(box.find("[data-command-show]").exists()).toBe(false);
});

it("waits with a spinner and no Copy while the command is pending", () => {
    const box = mount(TerminalCommand, { props: { pending: true } });

    expect(box.find("[data-command-pending]").exists()).toBe(true);
    expect(box.find("[data-command-text]").exists()).toBe(false);
    expect(box.find("[data-command-copy]").exists()).toBe(false);
});

function stubClipboard(writeText: () => Promise<void>): void {
    Object.defineProperty(navigator, "clipboard", { value: { writeText }, configurable: true });
}

it("says Copied once the command is copied", async () => {
    stubClipboard(vi.fn().mockResolvedValue(undefined));
    const box = mount(TerminalCommand, { props });

    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copied");
});

it("keeps Copy when the browser refuses, so you can try again", async () => {
    stubClipboard(vi.fn().mockRejectedValue(new Error("denied")));
    const box = mount(TerminalCommand, { props });

    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copy");

    stubClipboard(vi.fn().mockResolvedValue(undefined));
    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copied");
});
