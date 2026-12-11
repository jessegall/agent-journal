import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { showToast, shownToast } from "./toasts";

beforeEach(() => vi.useFakeTimers());
afterEach(() => vi.useRealTimers());

it("shows a notice for a few seconds, the newest replacing the one on screen", () => {
    showToast("First");
    showToast("Second");

    expect(shownToast.value).toBe("Second");

    vi.advanceTimersByTime(4000);

    expect(shownToast.value).toBeNull();
});
