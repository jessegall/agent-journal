// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import OneTimeCommand from "./OneTimeCommand.vue";

it("hides the command until Show", async () => {
    const box = mount(OneTimeCommand, {
        props: { command: "curl x | sh", showLabel: "Show", copyLabel: "Copy", copiedLabel: "Copied" },
    });

    expect(box.get("[data-command-text]").text()).not.toContain("curl");
    await box.get("[data-command-show]").trigger("click");
    expect(box.get("[data-command-text]").text()).toBe("curl x | sh");
});

const props = { command: "curl x | sh", showLabel: "Show", copyLabel: "Copy", copiedLabel: "Copied" };

function stubClipboard(writeText: () => Promise<void>): void {
    Object.defineProperty(navigator, "clipboard", { value: { writeText }, configurable: true });
}

it("says Copied once the command is copied", async () => {
    stubClipboard(vi.fn().mockResolvedValue(undefined));
    const box = mount(OneTimeCommand, { props });

    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copied");
});

it("keeps Copy when the browser refuses, so you can try again", async () => {
    stubClipboard(vi.fn().mockRejectedValue(new Error("denied")));
    const box = mount(OneTimeCommand, { props });

    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copy");

    stubClipboard(vi.fn().mockResolvedValue(undefined));
    await box.get("[data-command-copy]").trigger("click");
    await flushPromises();

    expect(box.get("[data-command-copy]").text()).toBe("Copied");
});
