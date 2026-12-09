import { beforeEach, describe, expect, it, vi } from "vitest";
import { HttpCancelledError, interceptors } from "@inertiajs/core";
import type { HttpResponse, InternalActiveVisit } from "@inertiajs/core";
import { reactive } from "vue";

const listeners = new Map<string, Array<(event: CustomEvent) => void>>();
const page = reactive({
    url: "/home",
    props: {
        viewer: { type: "owner", id: "user-1", canShare: true } as { type: string; id?: string; canShare: boolean },
    },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        on: (name: string, listener: (event: CustomEvent) => void) => {
            listeners.set(name, [...(listeners.get(name) ?? []), listener]);

            return () => undefined;
        },
    },
}));

const { clearProtectedViews, isRevealed, onPurge, protectVisitResponses, purge, trackProtectedRead } = await import(
    "./protectedView"
);

let visitCount = 0;

/** An active Inertia visit holding only the fields the response guard reads; it sends no header unless given. */
function activeVisit(
    fields: Pick<InternalActiveVisit, "id" | "only" | "onBeforeUpdate"> & Partial<Pick<InternalActiveVisit, "headers">>,
): InternalActiveVisit {
    return { headers: {}, url: new URL(page.url, "http://journal.local"), ...fields } as unknown as InternalActiveVisit;
}

function fire(name: string, visit: object): void {
    listeners.get(name)?.forEach((listener) => listener(new CustomEvent(name, { detail: { visit } })));
}

/**
 * Runs one visit that asked for these props and ended as given, at the page shown unless it names another address.
 */
function visit(
    only: string[],
    ending: { completed: boolean; cancelled?: boolean } = { completed: true },
    address: string = page.url,
): void {
    const id = `visit-${++visitCount}`;
    const url = new URL(address, "http://journal.local");
    fire("before", { id, only, url });
    fire("start", { id, only, url });
    fire("finish", {
        id,
        only,
        url,
        completed: ending.completed,
        cancelled: ending.cancelled ?? false,
        interrupted: false,
    });
}

describe("protected views", () => {
    beforeEach(() => {
        purge();
        page.url = "/home";
        page.props.viewer = { type: "owner", id: "user-1", canShare: true };
    });

    it("cancels a protected read still in flight when a newer visit starts, so its late answer is never installed", () => {
        const older = { cancel: vi.fn() };
        trackProtectedRead(older);

        fire("before", { id: "newer", only: ["page"] });

        expect(older.cancel).toHaveBeenCalledOnce();
    });

    it("reveals only the props a successful visit asked for, so a counts-only reload leaves a dialog hidden", () => {
        visit(["navigationCounts"]);

        expect(isRevealed("navigationCounts")).toBe(true);
        expect(isRevealed("inspector")).toBe(false);
    });

    it("reveals every prop of the page a visit to another tab of the same record opens", () => {
        visit([]);
        page.url = "/agents/2";

        visit(["tab", "tabComponent", "sessionItems"], { completed: true }, "/agents/2/sessions");

        expect(isRevealed("agent")).toBe(true);
    });

    it("hides protected props after a reconnect until a read that includes them succeeds", () => {
        visit(["page", "inspector"]);
        clearProtectedViews();

        expect(isRevealed("page")).toBe(false);
        visit(["navigationCounts"]);
        expect(isRevealed("page")).toBe(false);
        visit(["page"], { completed: false, cancelled: true });
        expect(isRevealed("page")).toBe(false);
        visit(["page"]);
        expect(isRevealed("page")).toBe(true);
        expect(isRevealed("inspector")).toBe(false);
    });

    it("reveals nothing for another user", () => {
        visit(["page"]);

        page.props.viewer = { type: "owner", id: "user-2", canShare: true };

        expect(isRevealed("page")).toBe(false);
    });

    it("clears what was revealed on a denial and calls every cleanup", () => {
        const cleanup = vi.fn();
        const stop = onPurge(cleanup);
        visit([]);
        expect(isRevealed("page")).toBe(true);

        purge();

        expect(isRevealed("page")).toBe(false);
        expect(cleanup).toHaveBeenCalledOnce();
        stop();
    });

    it("keeps the answer to an independent panel read", async () => {
        protectVisitResponses();
        const only = ["recordPanel.first"];
        const search = activeVisit({
            id: "search-call",
            only,
            onBeforeUpdate: () => {},
        });
        const response = {} as HttpResponse;
        fire("start", search);

        visit(["recordPanel.second"]);

        await expect(interceptors.processResponse(search, response)).resolves.toBe(response);
    });
});
