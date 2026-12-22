// @vitest-environment happy-dom
import { expect, it } from "vitest";
import type { PageActionData } from "@/generated/types/core";
import { askedAdditions, chosenAmong, isAsked, isBeingDeleted, rememberAsked } from "./askedActions";

function actionTo(href: string): PageActionData {
    return { label: "Go", href, method: "post", only: [], confirm: null, dialog: null } as unknown as PageActionData;
}

it("knows an action as chosen until the server answered", () => {
    const close = actionTo("/dock/1/close");
    const { onFinish } = rememberAsked(close);

    expect(isAsked(actionTo("/dock/1/close"))).toBe(true);
    expect(isAsked(actionTo("/dock/2/close"))).toBe(false);
    expect(isAsked(null)).toBe(false);

    onFinish?.({} as never);

    expect(isAsked(close)).toBe(false);
});

it("shows a choice as chosen at once, and the old one again when it did not come through", () => {
    const low = { action: actionTo("/tasks/1/priority/low"), isCurrent: true };
    const high = { action: actionTo("/tasks/1/priority/high"), isCurrent: false };
    const { onFinish } = rememberAsked(high.action);

    expect(chosenAmong([low, high])).toBe(high);

    onFinish?.({} as never);

    expect(chosenAmong([low, high])).toBe(low);
});

it.each(["/chats/1/messages/01ABC/delete", "/actions/DeleteTaskCommand/01ABC"])(
    "takes a record away while %s is on its way",
    (href) => {
        const { onFinish } = rememberAsked(actionTo(href));

        expect(isBeingDeleted("01ABC")).toBe(true);
        expect(isBeingDeleted("01ABD")).toBe(false);

        onFinish?.({} as never);

        expect(isBeingDeleted("01ABC")).toBe(false);
    },
);

it("keeps a record whose other action is on its way", () => {
    const { onFinish } = rememberAsked(actionTo("/tasks/01ABC/start"));

    expect(isBeingDeleted("01ABC")).toBe(false);

    onFinish?.({} as never);
});

it("shows what an action adds to a list while it is on its way, and no more once answered", () => {
    const pin = { ...actionTo("/commands/pin/chat-1"), adds: { list: "pins:chat-1", text: "Ship it" } };
    const { onFinish } = rememberAsked(pin);

    expect(askedAdditions("pins:chat-1")).toEqual([{ list: "pins:chat-1", text: "Ship it" }]);
    expect(askedAdditions("pins:chat-2")).toEqual([]);

    onFinish?.({} as never);

    expect(askedAdditions("pins:chat-1")).toEqual([]);
});
