// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
import Index from "./Index.vue";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, on: () => () => undefined },
}));

const row = {
    key: "r1",
    label: "Standup",
    line: null,
    href: null,
    icon: "clock",
    mark: null,
    markLabel: null,
    dueAt: "2026-12-01T09:00:00+00:00",
    state: "Open",
} as const;
const itemComponent = { owner: "Reminders", path: "pages/reminders/partials/ReminderItem" };

describe("the Reminders page", () => {
    it("draws each reminder through the reminder row its page object names, with its due time and state", async () => {
        const view = mount(Index, { props: { layout: listPageLayout({ items: [row], itemComponent }) } });
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.get("[data-reminders]").text()).toContain("Standup");
        expect(view.get("[data-reminder-status]").text()).toBe("Open");
        expect(view.find("time").attributes("datetime")).toBe("2026-12-01T09:00:00+00:00");
    });

    it("pages a long list, with the way back closed on the first page", () => {
        const pager = { page: 1, lastPage: 3, first_page_url: null, prev_page_url: null, next_page_url: "/reminders?page=2", last_page_url: "/reminders?page=3" };
        const view = mount(Index, { props: { layout: listPageLayout({ items: [row], pager }) } });

        expect(view.get("[data-list-pager-position]").text()).toBe("Page 1 of 3");
        expect(view.findAll("[data-list-pager] a").map((link) => link.text())).toEqual(["Next", "Last"]);
    });
});
