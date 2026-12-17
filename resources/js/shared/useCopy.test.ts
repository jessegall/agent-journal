// @vitest-environment happy-dom
import { effectScope } from "vue";
import { afterEach, describe, expect, it, vi } from "vitest";
import { shownToasts } from "@shared/toasts";
import { useCopy } from "./useCopy";

function stubClipboard(writeText: (text: string) => Promise<void>): void {
    Object.defineProperty(navigator, "clipboard", { value: { writeText }, configurable: true });
}

function stubSelectionCopy(isCopied: boolean): ReturnType<typeof vi.fn> {
    const execCommand = vi.fn().mockReturnValue(isCopied);

    Object.defineProperty(document, "execCommand", { value: execCommand, configurable: true });

    return execCommand;
}

afterEach(() => {
    shownToasts.value = [];
});

describe("copying a text", () => {
    it("says it worked", async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        stubClipboard(writeText);
        const { outcome, copy } = useCopy();

        await copy("abc");

        expect(writeText).toHaveBeenCalledWith("abc");
        expect(outcome.value).toBe("copied");
    });

    it("copies as a selection where the page has no clipboard, as over plain http", async () => {
        Object.defineProperty(navigator, "clipboard", { value: undefined, configurable: true });
        const execCommand = stubSelectionCopy(true);
        const { outcome, copy } = useCopy();

        await copy("abc");

        expect(execCommand).toHaveBeenCalledWith("copy");
        expect(outcome.value).toBe("copied");
        expect(document.querySelector("textarea")).toBeNull();
    });

    it("says it was refused, tells you, and works when tried again", async () => {
        stubClipboard(vi.fn().mockRejectedValue(new Error("denied")));
        stubSelectionCopy(false);
        const { outcome, copy } = useCopy();

        await copy("abc");

        expect(outcome.value).toBe("refused");
        expect(shownToasts.value.map((toast) => toast.tone)).toEqual(["danger"]);

        stubClipboard(vi.fn().mockResolvedValue(undefined));
        await copy("abc");

        expect(outcome.value).toBe("copied");
    });

    it("drops an answer that comes after the part is gone", async () => {
        let answer: () => void = () => undefined;
        stubClipboard(() => new Promise<void>((resolve) => (answer = resolve)));
        const scope = effectScope();
        const { outcome, copy } = scope.run(() => useCopy())!;

        const pending = copy("abc");
        scope.stop();
        answer();
        await pending;

        expect(outcome.value).toBe("idle");
    });
});
