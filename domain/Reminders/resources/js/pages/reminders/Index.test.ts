// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";
import type { ReminderList } from "@generated/types/reminders";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

function listOf(cards: ReminderList["cards"], page = 1, lastPage = 1): ReminderList {
    return { cards, page, lastPage, perPage: 25, total: cards.length };
}

describe("the Reminders page", () => {
    it("shows each reminder with its due time and status", () => {
        const view = mount(Index, {
            props: {
                reminders: listOf([{ id: "r1", title: "Standup", dueAt: "2026-12-01T09:00:00+00:00", status: "open" }]),
            },
        });

        expect(view.get("[data-reminders]").text()).toContain("Standup");
        expect(view.get("[data-reminder-status]").text()).toBe("Open");
        expect(view.find("time").attributes("datetime")).toBe("2026-12-01T09:00:00+00:00");
    });

    it("shows the empty state and no pager while there is no reminder", () => {
        const view = mount(Index, { props: { reminders: listOf([]) } });

        expect(view.find("[data-list-page-items]").exists()).toBe(false);
        expect(view.text()).toContain("No reminders yet");
        expect(view.find("[data-list-pager]").exists()).toBe(false);
    });

    it("pages a long list, with the way back closed on the first page", () => {
        const card = { id: "r1", title: "Standup", dueAt: "2026-12-01T09:00:00+00:00", status: "open" as const };
        const view = mount(Index, { props: { reminders: listOf([card], 1, 3) } });

        expect(view.get("[data-list-pager-position]").text()).toBe("Page 1 of 3");
        expect(view.findAll("[data-list-pager] a").map((link) => link.text())).toEqual(["Next", "Last"]);
    });
});
