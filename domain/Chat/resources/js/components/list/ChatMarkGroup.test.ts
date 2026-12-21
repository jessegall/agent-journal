// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { translate } from "@shared/translate";
import ChatMarkGroup from "./ChatMarkGroup.vue";
import type { ChatEntryData } from "@generated/types/chat";

function mark(id: string, text = "Searched", details: ChatEntryData["details"] = []): ChatEntryData {
    return {
        id,
        type: "mark",
        actorId: "a1",
        author: { name: "Ada", mark: null, isAgent: true },
        isByViewer: false,
        text,
        html: text,
        at: "2026-12-11T10:00:00+00:00",
        icon: "search",
        details,
        replyTo: null,
        delivery: { state: "read", label: "Read", isRead: true },
        reactions: [],
        card: null,
        groupLine: null,
        position: "2026-12-11T10:00:00.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    } as unknown as ChatEntryData;
}

/** The folding region around the group's list of marks. */
function listOf(view: VueWrapper): HTMLElement {
    return view.get("[data-chat-mark-group-items]").element.parentElement!;
}

describe("ChatMarkGroup", () => {
    it("folds marks of every kind into one line with their count and the newest, and lists each when opened", async () => {
        const newest = mark("m3", "Ran", [{ label: "Command", value: "npm test" }]);
        const view = mount(ChatMarkGroup, { props: { marks: [mark("m1"), mark("m2", "Read"), newest] } });
        const toggle = view.get("[data-chat-mark-group-toggle]");

        expect(toggle.text()).toContain(translate("chat.frontend.list.mark_group.steps", { count: 3 }));
        expect(view.get("[data-chat-mark-group-newest]").text()).toContain("Ran");
        expect(view.get("[data-chat-mark-group-newest]").text()).toContain("npm test");
        expect(toggle.attributes("aria-expanded")).toBe("false");
        expect(listOf(view).hasAttribute("inert")).toBe(true);

        await toggle.trigger("click");

        expect(toggle.attributes("aria-expanded")).toBe("true");
        expect(listOf(view).hasAttribute("inert")).toBe(false);
        expect(view.findAll("[data-chat-mark]")).toHaveLength(3);
    });

    it("counts lines of one sort in their own words, with only what the newest is about", () => {
        const task = (id: string, name: string) => ({
            ...mark(id, "Task created", [{ label: "About", value: name }]),
            groupLine: ":count tasks created",
        });
        const view = mount(ChatMarkGroup, {
            props: { marks: [task("m1", "Sort the list"), task("m2", "Fix the link")] },
        });

        expect(view.get("[data-chat-mark-group-toggle]").text()).toContain("2 tasks created");
        expect(view.get("[data-chat-mark-group-newest]").text()).toBe("Fix the link");
    });

    it("opens the dialog of the mark chosen inside the group", async () => {
        const view = mount(ChatMarkGroup, { props: { marks: [mark("m1"), mark("m2")] } });

        await view.get("[data-chat-mark-group-toggle]").trigger("click");
        await view.findAll("[data-chat-mark]")[1].trigger("click");

        expect(view.emitted("open")?.[0]?.[0]).toMatchObject({ id: "m2" });
    });
});
