import { describe, expect, it } from "vitest";
import { RequestBurst, RequestBursts } from "./requestBursts";

describe("RequestBursts", () => {
    it("stops every request that makes a burst within the window and reports it once, naming each", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBursts((burst) => reported.push(burst));

        const stopped = [
            bursts.isBurst("GET /chats/1 chat", 0),
            bursts.isBurst("GET /chats/1 web.agent-tool-call", 100),
            bursts.isBurst("GET /chats/1 chat.subagents", 200),
            bursts.isBurst("GET /chats/1 shell.notifications", 210),
        ];

        expect(stopped).toEqual([false, false, true, true]);
        expect(reported).toHaveLength(1);
        expect(reported[0].requests).toEqual([
            "GET /chats/1 chat",
            "GET /chats/1 web.agent-tool-call",
            "GET /chats/1 chat.subagents",
        ]);
    });

    it("stops and reports nothing for requests spread over more than the window", () => {
        const reported: RequestBurst[] = [];
        const bursts = new RequestBursts((burst) => reported.push(burst));

        const stopped = [
            bursts.isBurst("GET /chats/1 toolCall", 0),
            bursts.isBurst("GET /chats/1 toolCall", 300),
            bursts.isBurst("GET /chats/1 toolCall", 600),
        ];

        expect(stopped).toEqual([false, false, false]);
        expect(reported).toEqual([]);
    });
});
