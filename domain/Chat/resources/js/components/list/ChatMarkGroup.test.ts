// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { translate } from "@shared/translate";
import ChatMarkGroup from "./ChatMarkGroup.vue";
import type { ChatMarkEntryData, ChatSearchHitData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

function mark(id: string, text = "Searched", details: ChatMarkEntryData["details"] = []): ChatMarkEntryData {
    return {
        id,
        type: "mark",
        actorId: "a1",
        author: { name: "Ada", mark: null, isAgent: true },
        isByViewer: false,
        text,
        at: "2026-12-11T10:00:00+00:00",
        icon: "search",
        details,
        groupLine: null,
        position: "2026-12-11T10:00:00.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    } as unknown as ChatMarkEntryData;
}

/** A record a search found by its name. */
function record(title: string, href: string | null): ChatSearchHitData {
    return { title, href, record: null, line: null, messageCount: 0, messages: [] };
}

/** The folding region around the group's list of marks. */
function listOf(view: VueWrapper): HTMLElement {
    return view.get("[data-chat-mark-group-items]").element.parentElement!;
}

describe("ChatMarkGroup", () => {
    it("counts grouped searches and opens each search to the list of all it found", async () => {
        const one = {
            ...mark("one"),
            search: {
                words: "evening reminder",
                place: "in tasks",
                count: 3,
                hits: [
                    record("Write the reminder", "/tasks/reminder"),
                    record("Send the reminder", "/tasks/send"),
                    record("Talk", null),
                ],
                isOfMessages: false,
                placeRecord: null,
            },
        } satisfies ChatMarkEntryData;
        const two = {
            ...mark("two"),
            search: {
                words: "translation",
                place: "in the journal",
                count: 0,
                hits: [],
                isOfMessages: false,
                placeRecord: null,
            },
        } satisfies ChatMarkEntryData;
        const view = mount(ChatMarkGroup, { props: { marks: [one, two] } });

        expect(view.get("[data-chat-mark-group-toggle]").text()).toContain("2 searches · 3 results");
        await view.get("[data-chat-mark-group-toggle]").trigger("click");

        const searches = view.findAll("[data-search-toggle]");
        expect(searches[1].text()).toContain("No results");
        expect(searches[1].attributes("aria-expanded")).toBeUndefined();
        await searches[0].trigger("click");
        expect(searches[0].attributes("aria-expanded")).toBe("true");
        expect(searches[0].text()).toContain("in tasks");

        const hits = view.findAll("[data-search-hit]");
        expect(hits.map((hit) => hit.text())).toEqual(["Write the reminder", "Send the reminder", "Talk"]);
        expect(hits[0].attributes("href")).toBe("/tasks/reminder");

        await hits[2].trigger("click");

        expect(view.emitted("open")?.[0]?.[0]).toMatchObject({ id: "one" });
    });

    it("folds marks of every kind into one line with their count, and lists each when opened", async () => {
        const ran = mark("m3", "Ran", [{ label: "Command", value: "npm test" }]);
        const view = mount(ChatMarkGroup, { props: { marks: [mark("m1"), mark("m2", "Read"), ran] } });
        const toggle = view.get("[data-chat-mark-group-toggle]");

        expect(toggle.text()).toBe(translate("chat.frontend.list.mark_group.steps", { count: 3 }));
        expect(toggle.attributes("aria-expanded")).toBe("false");
        expect(listOf(view).hasAttribute("inert")).toBe(true);
        expect(view.findAll("[data-chat-mark]")).toHaveLength(0);

        await toggle.trigger("click");

        expect(toggle.attributes("aria-expanded")).toBe("true");
        expect(listOf(view).hasAttribute("inert")).toBe(false);
        expect(view.findAll("[data-chat-mark]")).toHaveLength(3);

        await toggle.trigger("click");

        expect(listOf(view).hasAttribute("inert")).toBe(true);
        expect(view.findAll("[data-chat-mark]")).toHaveLength(3);
    });

    it("counts lines of one sort in their own words alone", () => {
        const task = (id: string, name: string) => ({
            ...mark(id, "Task created", [{ label: "About", value: name }]),
            groupLine: ":count tasks created",
        });
        const view = mount(ChatMarkGroup, {
            props: { marks: [task("m1", "Sort the list"), task("m2", "Fix the link")] },
        });

        expect(view.get("[data-chat-mark-group-toggle]").text()).toBe("2 tasks created");
    });

    it("opens the dialog of the mark chosen inside the group", async () => {
        const view = mount(ChatMarkGroup, { props: { marks: [mark("m1"), mark("m2")] } });

        await view.get("[data-chat-mark-group-toggle]").trigger("click");
        await view.findAll("[data-chat-mark]")[1].trigger("click");

        expect(view.emitted("open")?.[0]?.[0]).toMatchObject({ id: "m2" });
    });
});
