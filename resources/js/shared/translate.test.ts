import { expect, it, vi } from "vitest";
import { translate } from "./translate";

vi.mock("@generated/texts", () => ({
    texts: { "core.frontend.feedback.step_bars.step_of": "{1} :count step|[2,*] :count steps" },
}));

it("gives a counted text in the form for its count", () => {
    expect(translate("core.frontend.feedback.step_bars.step_of", { count: 1 })).toBe("1 step");
    expect(translate("core.frontend.feedback.step_bars.step_of", { count: 5 })).toBe("5 steps");
});
