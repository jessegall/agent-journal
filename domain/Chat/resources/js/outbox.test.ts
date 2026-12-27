// @vitest-environment happy-dom
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { forgetUnsent, keepUnsent, unsentMessages } from "./outbox";

const message = (key: string, chat = "a") => ({ key, chat, body: `Body ${key}`, replyTo: null });

beforeEach(() => window.localStorage.clear());

afterEach(() => {
    vi.restoreAllMocks();
});

it("keeps the messages of each chat in their order, each once, until they are sent", () => {
    keepUnsent(message("1"));
    keepUnsent(message("2"));
    keepUnsent(message("2"));
    keepUnsent(message("3", "b"));

    expect(unsentMessages("a").map(({ key }) => key)).toEqual(["1", "2"]);

    forgetUnsent({ key: "1", chat: "a" });

    expect(unsentMessages("a").map(({ key }) => key)).toEqual(["2"]);
    expect(unsentMessages("b").map(({ body }) => body)).toEqual(["Body 3"]);
});

it("keeps a changed message in its place before the ones written after it", () => {
    keepUnsent(message("1"));
    keepUnsent(message("2"));
    keepUnsent({ ...message("1"), body: "Changed", revision: 1 });

    expect(unsentMessages("a").map(({ key, body }) => `${key}:${body}`)).toEqual(["1:Changed", "2:Body 2"]);
});

it("starts over when what the browser kept cannot be read", () => {
    window.localStorage.setItem("private:chat-outbox:a", "{");

    expect(unsentMessages("a")).toEqual([]);
});

it("reads the messages an earlier version of the journal kept", () => {
    const kept = [{ key: "1", chat: "a", body: "Before the update", replyTo: null }];

    window.localStorage.setItem("private:chat-outbox:a", JSON.stringify(kept));

    expect(unsentMessages("a")).toEqual(kept);
});

it("keeps a message for this visit when the browser stores nothing", () => {
    vi.spyOn(console, "warn").mockImplementation(() => undefined);
    vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
        throw new Error("denied");
    });

    keepUnsent(message("1", "c"));

    expect(unsentMessages("c").map(({ key }) => key)).toEqual(["1"]);

    forgetUnsent({ key: "1", chat: "c" });

    expect(unsentMessages("c")).toEqual([]);
});
