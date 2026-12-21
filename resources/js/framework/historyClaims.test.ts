// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";
import { historyClaimRegistry } from "./historyClaims";

describe("historyClaimRegistry", () => {
    it("lets a claim answer a step through the history in place of who listens after it, until it stops", () => {
        const inertia = vi.fn();
        const claim = vi.fn(() => true);

        historyClaimRegistry.watchHistory();
        window.addEventListener("popstate", inertia);

        const stop = historyClaimRegistry.add(claim);

        window.dispatchEvent(new PopStateEvent("popstate"));

        expect(claim).toHaveBeenCalledOnce();
        expect(inertia).not.toHaveBeenCalled();

        claim.mockReturnValue(false);
        window.dispatchEvent(new PopStateEvent("popstate"));

        expect(inertia).toHaveBeenCalledOnce();

        stop();
        window.dispatchEvent(new PopStateEvent("popstate"));

        expect(claim).toHaveBeenCalledTimes(2);
    });
});
