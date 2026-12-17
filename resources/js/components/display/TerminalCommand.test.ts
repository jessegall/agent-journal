// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import TerminalCommand from "./TerminalCommand.vue";

const props = { command: "curl x | sh", copyLabel: "Copy", copiedLabel: "Copied" };

it("shows the whole command, wrapped, never masked or cut", () => {
    const long = `curl -fsSL https://journal.test/link/${"a".repeat(120)} | sh`;
    const box = mount(TerminalCommand, { props: { ...props, command: long } });

    expect(box.get("[data-command-text]").text()).toBe(long);
    expect(box.get("[data-command-text]").classes()).toContain("whitespace-pre-wrap");
    expect(box.find("[data-command-show]").exists()).toBe(false);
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
    Object.defineProperty(document, "execCommand", { value: () => false, configurable: true });
    const box = mount(TerminalCommand, { props });

    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copy");

    stubClipboard(vi.fn().mockResolvedValue(undefined));
    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copied");
});
