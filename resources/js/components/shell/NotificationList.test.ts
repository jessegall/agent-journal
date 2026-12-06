// @vitest-environment happy-dom
import type { NotificationPage } from "@/generated/types/all";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { NotificationLoadState } from "@/composables/notificationStore";
import NotificationList from "./NotificationList.vue";

function pageOf(unread: number, readAt: string | null): NotificationPage {
    return {
        through: "1",
        version: "1",
        unread,
        nextCursor: null,
        changesCursor: "cursor",
        items: [
            {
                id: "receipt-1",
                sequence: 1,
                readAt,
                title: "<b>Which port?</b>",
                target: {
                    key: "inbox.question",
                    id: "message-1",
                    url: "/inbox?question=message-1",
                    projectId: null,
                },
            },
        ],
    };
}

function listOf(state: NotificationLoadState, page: NotificationPage | null, paging: Partial<Paging> = {}) {
    return mount(NotificationList, {
        props: {
            id: "panel",
            state,
            page,
            items: page?.items ?? [],
            hasOlder: false,
            olderFailed: false,
            hasNewItems: false,
            pending: new Set<string>(),
            canChange: true,
            lastOpenedId: undefined,
            ...paging,
        },
    });
}

type Paging = { hasOlder: boolean; olderFailed: boolean; hasNewItems: boolean };

describe("NotificationList", () => {
    it("says there are no notifications yet for an empty history", () => {
        const list = listOf("loaded", {
            through: null,
            version: "0",
            unread: 0,
            nextCursor: null,
            changesCursor: null,
            items: [],
        });

        expect(list.text()).toContain("You're all caught up");
    });

    it("shows a failed first load with Retry and never an empty list", () => {
        const list = listOf("failed", null);

        expect(list.text()).toContain("Couldn't load notifications");
        expect(list.text()).not.toContain("You're all caught up");
        expect(list.find("button").text()).toBe("Retry");
    });

    it("gives an unread row an Open link and a Mark read button, its title as literal text", async () => {
        const list = listOf("loaded", pageOf(1, null));

        expect(list.find('a[data-open="receipt-1"]').attributes("href")).toBe("/inbox?question=message-1");
        expect(list.text()).toContain("<b>Which port?</b>");
        expect(list.find("b").exists()).toBe(false);

        await list
            .findAll("button")
            .find((button) => button.text() === "Mark read")
            ?.trigger("click");

        expect(list.emitted("read")).toEqual([["receipt-1"]]);
    });

    it("keeps a read row and says all caught up", () => {
        const list = listOf("loaded", pageOf(0, "2026-11-22T10:00:00+00:00"));

        expect(list.text()).toContain("All caught up");
        expect(list.find('a[data-open="receipt-1"]').exists()).toBe(true);
        expect(list.findAll("button").map((button) => button.text())).toEqual(["Mark all read"]);
        expect(list.find("button").attributes("disabled")).toBeDefined();
    });

    it("keeps the rows when a refresh failed", () => {
        const list = listOf("refreshFailed", pageOf(1, null));

        expect(list.text()).toContain("Couldn't refresh notifications");
        expect(list.find('a[data-open="receipt-1"]').exists()).toBe(true);
    });

    it("offers Load older, a retry of the same page after a failure, and the new-items control", async () => {
        const older = listOf("loaded", pageOf(1, null), { hasOlder: true });
        await older
            .findAll("button")
            .find((button) => button.text() === "Load older")
            ?.trigger("click");
        expect(older.emitted("loadOlder")).toHaveLength(1);

        const failed = listOf("loaded", pageOf(1, null), {
            hasOlder: true,
            olderFailed: true,
        });
        expect(failed.text()).toContain("Couldn't refresh notifications");
        expect(failed.text()).not.toContain("Load older");

        const arrived = listOf("loaded", pageOf(1, null), { hasNewItems: true });
        await arrived
            .findAll("button")
            .find((button) => button.text() === "New notifications")
            ?.trigger("click");
        expect(arrived.emitted("revealNew")).toHaveLength(1);
    });

    it("sends Mark all from the list", async () => {
        const list = listOf("loaded", pageOf(1, null));

        await list
            .findAll("button")
            .find((button) => button.text() === "Mark all read")
            ?.trigger("click");

        expect(list.emitted("markAll")).toHaveLength(1);
    });

    it("keeps a long title inside its row with the whole title in both actions and no accent marker", () => {
        const long = "A".repeat(200);
        const page = pageOf(1, null);
        const list = listOf("loaded", {
            ...page,
            items: [{ ...page.items[0], title: long }],
        });

        expect(list.find('a[data-open="receipt-1"]').attributes("aria-label")).toBe(`Open ${long}`);
        expect(list.findAll("button").some((button) => button.attributes("aria-label") === `Mark ${long} read`)).toBe(
            true,
        );
        expect(list.find("p.line-clamp-2").attributes("title")).toBe(long);
        expect(list.html()).not.toContain("bg-brand");
    });
});
