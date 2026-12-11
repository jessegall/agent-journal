// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { isOtherSite } from "./otherSite";

it("keeps the journal's own pages inside the app, whether paths or full addresses", () => {
    expect(isOtherSite("/chats/new")).toBe(false);
    expect(isOtherSite(`${window.location.origin}/chats/new`)).toBe(false);
    expect(isOtherSite({ url: "/tasks", method: "get" })).toBe(false);
    expect(isOtherSite(undefined)).toBe(false);
});

it("leads off the journal for another origin", () => {
    expect(isOtherSite("https://auth.openai.com/codex/device")).toBe(true);
    expect(isOtherSite("//example.com/page")).toBe(true);
});
