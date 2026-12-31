// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { ListPageItemData } from "@/generated/types/core";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { visit },
}));

const { openNotification, isOpeningNotification } = await import("./openNotification");

const ADDRESS = "/actions/UpdateNotificationCommand/n1?status=read";

function item(overrides: Partial<ListPageItemData> = {}): ListPageItemData {
    return {
        key: "n1",
        label: "Task done",
        href: "/notifications/n1",
        openAction: { method: "post", href: ADDRESS, label: "Mark read" },
        isUnread: true,
        ...overrides,
    } as unknown as ListPageItemData;
}

function click(init: MouseEventInit = {}): MouseEvent {
    return new MouseEvent("click", { bubbles: true, cancelable: true, button: 0, ...init });
}

describe("opening a notification", () => {
    beforeEach(() => {
        visit.mockReset();
    });

    // A post that a test leaves on its way ends here, as the item counts as being opened until then.
    afterEach(() => {
        if (isOpeningNotification("n1")) visit.mock.calls[0][1].onFinish();
    });

    it("marks it read with one post, then visits its address, and counts it read meanwhile", () => {
        const event = click();

        openNotification(event, item());

        expect(event.defaultPrevented).toBe(true);
        expect(isOpeningNotification("n1")).toBe(true);
        expect(visit).toHaveBeenCalledTimes(1);
        expect(visit.mock.calls[0][0]).toBe(ADDRESS);
        expect(visit.mock.calls[0][1]).toMatchObject({ method: "post", preserveState: true });
    });

    it("visits the notification's address once the post has ended", () => {
        openNotification(click(), item());

        visit.mock.calls[0][1].onFinish();

        expect(isOpeningNotification("n1")).toBe(false);
        expect(visit).toHaveBeenLastCalledWith("/notifications/n1", { preserveScroll: true });
    });

    it("only marks it with a click that opens a new tab, and lets the browser open the address", () => {
        const event = click({ ctrlKey: true });

        openNotification(event, item());
        visit.mock.calls[0][1].onFinish();

        expect(event.defaultPrevented).toBe(false);
        expect(visit).toHaveBeenCalledTimes(1);
    });

    it("does nothing for an item without an open action, such as one already read", () => {
        const event = click();

        openNotification(event, item({ openAction: null, isUnread: false }));

        expect(event.defaultPrevented).toBe(false);
        expect(visit).not.toHaveBeenCalled();
    });

    it("marks it, and visits nothing more, for one that leads nowhere", () => {
        openNotification(click(), item({ href: null }));
        visit.mock.calls[0][1].onFinish();

        expect(visit).toHaveBeenCalledTimes(1);
    });
});
