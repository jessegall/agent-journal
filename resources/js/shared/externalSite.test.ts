// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { isDifferentSite } from "./externalSite";

it("keeps the journal's own pages inside the app, whether paths or full addresses", () => {
    expect(isDifferentSite("/threads/new")).toBe(false);
    expect(isDifferentSite(`${window.location.origin}/threads/new`)).toBe(false);
    expect(isDifferentSite({ url: "/notes", method: "get" })).toBe(false);
    expect(isDifferentSite(undefined)).toBe(false);
});

it("leads off the journal for another origin", () => {
    expect(isDifferentSite("https://auth.openai.com/codex/device")).toBe(true);
    expect(isDifferentSite("//example.com/page")).toBe(true);
});
