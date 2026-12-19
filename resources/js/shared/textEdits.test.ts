// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";
import { shownToasts } from "@shared/toasts";
import { editText } from "./textEdits";

function stubClipboard(clipboard: { readText: () => Promise<string> } | undefined): void {
    Object.defineProperty(navigator, "clipboard", { value: clipboard, configurable: true });
}

function field(): HTMLInputElement {
    const input = document.createElement("input");

    input.value = "code: ";
    document.body.append(input);
    input.setSelectionRange(6, 6);

    return input;
}

afterEach(() => {
    shownToasts.value = [];
});

describe("pasting from the menu", () => {
    it("puts the clipboard's text in the field", async () => {
        const input = field();
        stubClipboard({ readText: vi.fn().mockResolvedValue("1234") });

        await editText("paste", input, "");

        expect(input.value).toBe("code: 1234");
        expect(shownToasts.value).toHaveLength(0);
    });

    it("names the keys where a page cannot read the clipboard, such as on a plain http address", async () => {
        const input = field();
        stubClipboard(undefined);

        await editText("paste", input, "");

        expect(input.value).toBe("code: ");
        expect(document.activeElement).toBe(input);
        expect(shownToasts.value).toHaveLength(1);
    });
});
