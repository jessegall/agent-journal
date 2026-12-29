// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ChatConnectionData } from "@generated/types/chat";
import ChatConnectionLine from "./ChatConnectionLine.vue";

const connected: ChatConnectionData = {
    name: "Journal of Tobias",
    state: "connected",
    since: null,
    waitingIds: [],
    held: null,
    workOptions: [],
    workSettings: [],
    ending: null,
};

function lineOf(connection: ChatConnectionData): string {
    return mount(ChatConnectionLine, { props: { connection } }).text();
}

describe("the other journal in the bar of a chat", () => {
    it("shows only its name while the line is up", () => {
        expect(lineOf(connected)).toBe("Journal of Tobias");
    });

    it("says since when it is away, and that the chat ended", () => {
        const away = lineOf({ ...connected, state: "away", since: new Date().toISOString() });

        expect(away).toMatch(/Offline · since \d/);
        expect(lineOf({ ...connected, state: "ended" })).toContain("Closed");
    });
});
