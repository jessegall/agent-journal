// @vitest-environment happy-dom
import { afterEach, expect, it, vi } from "vitest";
import { keyLabel } from "./keyLabel";

function openOn(userAgent: string): void {
    vi.spyOn(navigator, "userAgent", "get").mockReturnValue(userAgent);
}

afterEach(() => vi.restoreAllMocks());

it("calls the key Command on a computer of Apple", () => {
    openOn("Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36");

    expect(keyLabel("Ctrl K")).toBe("⌘ K");
    expect(keyLabel("Ctrl")).toBe("⌘");
});

it("calls it Ctrl anywhere else, and leaves other keys alone", () => {
    openOn("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36");

    expect(keyLabel("Ctrl K")).toBe("Ctrl K");
    expect(keyLabel("Alt")).toBe("Alt");
});
