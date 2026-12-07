// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from "vitest";
import { useSelectedAgent, useOpenSessionDialog } from "./useSelectedAgent";

describe("useSelectedAgent", () => {
    beforeEach(() => window.sessionStorage.clear());

    it("keeps the agent chosen in Design apart from Release and from another viewer", () => {
        useSelectedAgent("ada", "design").keep("codex");
        useSelectedAgent("ada", "release").keep("claude");

        expect(useSelectedAgent("ada", "design").read()).toBe("codex");
        expect(useSelectedAgent("ada", "release").read()).toBe("claude");
        expect(useSelectedAgent("bea", "design").read()).toBeNull();
    });

    it("keeps one agent's open switch dialog without touching another agent's", () => {
        useOpenSessionDialog("ada", "codex").keep("switch");

        expect(useOpenSessionDialog("ada", "codex").read()).toBe("switch");
        expect(useOpenSessionDialog("ada", "claude").read()).toBeNull();

        useOpenSessionDialog("ada", "codex").forget();
        expect(useOpenSessionDialog("ada", "codex").read()).toBeNull();
    });
});
