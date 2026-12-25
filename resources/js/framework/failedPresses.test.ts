import { beforeEach, describe, expect, it, vi } from "vitest";
import type { VisitOptions } from "@inertiajs/core";
import { shownToasts } from "@shared/toasts";
import { FailedPressMiddleware } from "./failedPresses";

function sent(options: Partial<VisitOptions>): VisitOptions {
    const next = vi.fn();

    new FailedPressMiddleware().visit(
        { href: "/actions/StopDriverRunCommand/1", options: options as VisitOptions },
        next,
    );

    return next.mock.calls[0]?.[0].options as VisitOptions;
}

function failOf({ onNetworkError }: VisitOptions): void {
    onNetworkError?.(new Error("Network error") as never);
}

beforeEach(() => {
    shownToasts.value = [];
});

describe("failed presses", () => {
    it("says so when a press does not reach the journal", () => {
        failOf(sent({ method: "post" }));

        expect(shownToasts.value.map(({ tone }) => tone)).toEqual(["danger"]);
    });

    it("leaves a page that handles it itself alone, and a visit that only reads", () => {
        const restore = vi.fn();

        failOf(sent({ method: "post", onNetworkError: restore }));
        failOf(sent({ method: "get" }));

        expect(restore).toHaveBeenCalledOnce();
        expect(shownToasts.value).toEqual([]);
    });
});
