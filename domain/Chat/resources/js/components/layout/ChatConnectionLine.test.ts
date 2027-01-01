// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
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
    const wrapper = mount(ChatConnectionLine, { props: { connection } });
    const text = wrapper.text();
    wrapper.unmount();

    return text;
}

describe("the other journal in the bar of a chat", () => {
    afterEach(() => vi.useRealTimers());

    it("shows only its name while the line is up", () => {
        expect(lineOf(connected)).toBe("Journal of Tobias");
    });

    it("says since when it is away, and that the chat ended", () => {
        vi.setSystemTime(new Date(2027, 0, 1, 12));
        const since = new Date(2027, 0, 1, 10, 12).toISOString();
        const away = lineOf({ ...connected, state: "away", since });

        expect(away).toContain("Offline since 10:12");
        expect(lineOf({ ...connected, state: "ended" })).toContain("Closed");
    });
});
