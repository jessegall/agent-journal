// @vitest-environment happy-dom
import { beforeEach, expect, it } from "vitest";
import { forgetUnsent, keepUnsent, unsentMessages } from "./outbox";

const message = (key: string, chat = "a") => ({ key, chat, body: `Body ${key}`, replyTo: null });

beforeEach(() => window.localStorage.clear());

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
