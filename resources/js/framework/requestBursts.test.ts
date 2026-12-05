import { describe, expect, it } from "vitest";
import { RequestBurst, RequestBursts } from "./requestBursts";

describe("RequestBursts", () => {
    it("reports three requests started within the window once, naming each", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBursts((burst) => reported.push(burst));

        bursts.record("GET /chats/1 chat", 0);
        bursts.record("GET /chats/1 web.agent-tool-call", 100);
        bursts.record("GET /chats/1 chat.subagents", 200);
        bursts.record("GET /chats/1 shell.notifications", 210);

        expect(reported).toHaveLength(1);
        expect(reported[0].requests).toEqual([
            "GET /chats/1 chat",
            "GET /chats/1 web.agent-tool-call",
            "GET /chats/1 chat.subagents",
        ]);
    });

    it("reports nothing for requests spread over more than the window", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBursts((burst) => reported.push(burst));

        bursts.record("GET /chats/1 toolCall", 0);
        bursts.record("GET /chats/1 toolCall", 300);
        bursts.record("GET /chats/1 toolCall", 600);

        expect(reported).toEqual([]);
    });
});
