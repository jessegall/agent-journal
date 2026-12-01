import { describe, expect, it } from "vitest";
import { withChoice } from "./choices";

describe("a choice among ids", () => {
    it("adds an id once chosen, removes it once unchosen and keeps the others in order", () => {
        expect(withChoice(["a", "b"], "c", true)).toEqual(["a", "b", "c"]);
        expect(withChoice(["a", "b"], "a", true)).toEqual(["b", "a"]);
        expect(withChoice(new Set(["a", "b", "c"]), "b", false)).toEqual(["a", "c"]);
    });
});
