// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ChatSearchData, ChatSearchHitData, ChatSearchMessageData } from "@generated/types/chat";
import SearchMarkLine from "./SearchMarkLine.vue";

function message(number: number): ChatSearchMessageData {
    return {
        writer: `Writer ${number}`,
        at: "2026-12-11T10:00:00+00:00",
        line: `Line ${number} stands In Focus here`,
        href: `/chats/talk?message=${number}`,
    };
}

function chat(title: string, numbers: number[], messageCount = numbers.length): ChatSearchHitData {
    return { title, href: "/chats/talk", record: "inbox:1", line: null, messageCount, messages: numbers.map(message) };
}

const task: ChatSearchHitData = {
    title: "Fix the page",
    href: "/tasks/1",
    record: "task:1",
    line: "Nothing is in focus.",
    messageCount: 0,
    messages: [],
};

function lineOf(changes: Partial<ChatSearchData>) {
    const search = {
        words: "in focus",
        place: "in chats",
        count: 0,
        hits: [],
        isOfMessages: false,
        placeRecord: null,
        ...changes,
    };

    return mount(SearchMarkLine, { props: { search, author: "Ada" } });
}

describe("SearchMarkLine", () => {
    it("counts the messages of a chat and lists each with its writer, its words marked and its own address", () => {
        const view = lineOf({ count: 2, hits: [chat("Talk", [1, 2])], isOfMessages: true });
        const places = view.findAll("[data-search-hit]");

        expect(view.get("[data-search-toggle]").text()).toContain("2 messages");
        expect(places).toHaveLength(2);
        expect(places[0].text()).toContain("Writer 1");
        expect(places[0].find("time").exists()).toBe(true);
        expect(places[0].text()).not.toContain("Talk");
        expect(places[0].get("mark").text()).toBe("In Focus");
        expect(places[1].attributes("href")).toBe("/chats/talk?message=2");
        expect(view.find("[data-search-older]").exists()).toBe(false);
    });

    it("says how many older messages are not listed", () => {
        const view = lineOf({ count: 9, hits: [chat("Talk", [1, 2], 9)], isOfMessages: true });

        expect(view.get("[data-search-older]").text()).toBe("7 older");
    });

    it("names the chat of each message beside another record, which shows its line", () => {
        const view = lineOf({ count: 2, hits: [chat("Talk", [1]), task] });
        const places = view.findAll("[data-search-hit]");

        expect(view.get("[data-search-toggle]").text()).toContain("2 results");
        expect(places[0].text()).toContain("Talk");
        expect(places[1].text()).toContain("Fix the page");
        expect(places[1].get("[data-found-sentence]").text()).toBe("Nothing is in focus.");
        expect(places[1].attributes("href")).toBe("/tasks/1");
    });
});
