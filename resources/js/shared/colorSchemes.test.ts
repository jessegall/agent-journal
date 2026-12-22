import { expect, it } from "vitest";
import { colorSchemes } from "./colorSchemes";

it("opens in Islands Dark and gives every scheme but the journal's own the same set of colours", () => {
    const [first, ...others] = colorSchemes;
    const names = Object.keys(first.variables);

    expect(first.key).toBe("islands-dark");
    expect(names).toContain("--script-keyword");

    for (const scheme of others) {
        expect(Object.keys(scheme.variables)).toEqual(scheme.key === "journal" ? [] : names);
    }
});
