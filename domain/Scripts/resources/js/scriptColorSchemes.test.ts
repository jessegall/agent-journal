import { expect, it } from "vitest";
import { scriptColorSchemes } from "./scriptColorSchemes";

it("opens in Islands Dark and gives every scheme but the journal's own the same set of colours", () => {
    const [first, ...others] = scriptColorSchemes;
    const names = Object.keys(first.variables);

    expect(first.key).toBe("islands-dark");
    expect(names).toContain("--script-keyword");

    for (const scheme of others) {
        expect(Object.keys(scheme.variables)).toEqual(scheme.key === "journal" ? [] : names);
    }
});
