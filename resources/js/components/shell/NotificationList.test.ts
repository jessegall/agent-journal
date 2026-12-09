// @vitest-environment happy-dom
import type { NotificationHistoryResetData } from "@/generated/types/core";
import type { NotificationPage } from "@/generated/types/all";
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { computed, ref } from "vue";
import type { NotificationLoadState } from "@/composables/notificationStore";
import NotificationList from "./NotificationList.vue";

type Reload = { only?: string[]; reset?: string[] };

const reloads: Reload[] = [];
const receipts = ref<NotificationPage | NotificationHistoryResetData | null | undefined>(undefined);

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    router: { reload: (options: Reload) => reloads.push(options) },
    useProp: () => ({ value: computed(() => receipts.value) }),
    InfiniteScroll: {
        template:
            '<div :data-scroll="data"><slot name="next" :fetch="() => undefined" :has-more="true" :loading="false" /></div>',
        props: ["data"],
    },
}));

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

function listOf(state: NotificationLoadState, page: NotificationPage | null) {
    return mount(NotificationList, {
        props: {
            id: "panel",
            state,
            page,
            shownItem: (item) => item,
            historyRestarts: 0,
            pending: new Set<string>(),
            canChange: true,
            lastOpenedId: undefined,
        },
    });
}

enableAutoUnmount(afterEach);

describe("NotificationList", () => {
    beforeEach(() => {
        reloads.length = 0;
        receipts.value = undefined;
    });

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

    it("reads its history from the head on opening and offers older pages through the scroller", async () => {
        const list = listOf("loaded", pageOf(1, null));
        expect(reloads).toEqual([
            { only: ["notificationReceipts"], reset: ["notificationReceipts"], preserveUrl: true },
        ]);

        receipts.value = { ...pageOf(1, null), nextCursor: "older" };
        await flushPromises();

        expect(list.find('[data-scroll="notificationReceipts"]').exists()).toBe(true);
        expect(list.text()).toContain("Load older");
    });

    it("offers the new head above the history and restarts the history from it", async () => {
        const list = listOf("loaded", pageOf(2, null));
        const older = pageOf(1, null);
        receipts.value = { ...older, items: [{ ...older.items[0], id: "receipt-0" }] };
        await flushPromises();
        reloads.length = 0;

        await list
            .findAll("button")
            .find((button) => button.text() === "New notifications")
            ?.trigger("click");

        expect(reloads).toHaveLength(1);
        expect(reloads[0].reset).toEqual(["notificationReceipts"]);
    });

    it("restarts the history on a reset and shows no old rows when it is unavailable", async () => {
        const list = listOf("loaded", pageOf(1, null));
        reloads.length = 0;

        receipts.value = { isReset: true };
        await flushPromises();
        expect(reloads).toHaveLength(1);

        receipts.value = null;
        await flushPromises();
        expect(list.text()).toContain("Notifications are not available");
        expect(list.find('a[data-open="receipt-1"]').exists()).toBe(false);
    });

    it("restarts the history when the store asks", async () => {
        const list = listOf("loaded", pageOf(1, null));
        reloads.length = 0;

        await list.setProps({ historyRestarts: 1 });

        expect(reloads).toHaveLength(1);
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
