// @vitest-environment happy-dom
import { describe, expect, it } from "vitest";
import { useOpenChats } from "./useOpenChats";

describe("useOpenChats", () => {
    it("brings back the tabs kept in the browser, the most recently used first", () => {
        localStorage.setItem(
            "journal.open-chats.user-kept",
            JSON.stringify({ agentIds: ["agent-2", "agent-3"], recent: ["agent-3", "agent-2"] }),
        );

        const chats = useOpenChats("user-kept");

        expect([chats.chats.agentIds, chats.chats.recent]).toEqual([
            ["agent-2", "agent-3"],
            ["agent-3", "agent-2"],
        ]);
    });

    it("puts a newly opened chat last among the tabs and first among the recent ones", () => {
        const chats = useOpenChats("user-opens");
        chats.open("agent-2");
        chats.open("agent-3");

        expect([chats.chats.agentIds, chats.chats.recent]).toEqual([
            ["agent-2", "agent-3"],
            ["agent-3", "agent-2"],
        ]);
    });
});
