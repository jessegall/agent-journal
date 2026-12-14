// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatMarkGroup from "./ChatMarkGroup.vue";
import type { ChatEntryData } from "@generated/types/chat";

function mark(id: string): ChatEntryData {
    return {
        id,
        type: "mark",
        actorId: "a1",
        author: { name: "Ada", mark: null, isAgent: true },
        isByViewer: false,
        text: "Searched",
        html: "Searched",
        at: "2026-12-11T10:00:00+00:00",
        icon: "search",
        details: [],
        replyTo: null,
        delivery: { state: "read", label: "Read", isRead: true },
        reactions: [],
        card: null,
        position: "2026-12-11T10:00:00.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    } as unknown as ChatEntryData;
}

describe("ChatMarkGroup", () => {
    it("folds the marks into one line with their count, and lists each when opened", async () => {
        const view = mount(ChatMarkGroup, { props: { marks: [mark("m1"), mark("m2"), mark("m3")] } });

        expect(view.get("[data-chat-mark-group-count]").text()).toBe("3");
        expect(view.find("[data-chat-mark-group-items]").exists()).toBe(false);

        await view.get("[data-chat-mark-group-toggle]").trigger("click");

        expect(view.findAll("[data-chat-mark]")).toHaveLength(3);
    });

    it("opens the dialog of the mark chosen inside the group", async () => {
        const view = mount(ChatMarkGroup, { props: { marks: [mark("m1"), mark("m2")] } });

        await view.get("[data-chat-mark-group-toggle]").trigger("click");
        await view.findAll("[data-chat-mark]")[1].trigger("click");

        expect(view.emitted("open")?.[0]?.[0]).toMatchObject({ id: "m2" });
    });
});
