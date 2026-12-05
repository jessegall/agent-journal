// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";

type Handler = (event: { detail: Record<string, unknown> }) => void;

const FIRST = "01jd8x0g9m3qz6v4k2t7r5w1ca";
const SECOND = "01jd8x0g9m3qz6v4k2t7r5w1cb";
const LISTED = [{ id: FIRST }, { id: SECOND }];

const handlers: Record<string, Handler> = {};
const calls: string[] = [];
const visits: string[] = [];
const page = { props: { projects: LISTED, selectedProject: null as string | null } };
let refusal: ((response: { status: number }) => boolean | void) | undefined;

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        on: (name: string, handler: Handler) => (handlers[name] = handler),
        cancelAll: () => calls.push("cancelAll"),
        reload: () => calls.push("reload"),
        visit: (address: string, options?: { onHttpException?: (response: { status: number }) => boolean | void }) => {
            calls.push("visit");
            visits.push(address);
            refusal = options?.onHttpException ?? refusal;
        },
    },
}));

const { followProjectChoice, projectHeaders, useProject } = await import("./useProject");

followProjectChoice();

function headersOfNextVisit(named: Record<string, string> = {}): Record<string, string> {
    const visit = { headers: { ...named } };
    handlers.before({ detail: { visit } });

    return visit.headers;
}

function arriveAt(selectedProject: string | null): void {
    handlers.navigate({ detail: { page: { props: { projects: LISTED, selectedProject } } } });
}

describe("useProject", () => {
    it("shows the choice the server drew the page for", () => {
        page.props.selectedProject = FIRST;

        expect(useProject().chosen.value).toBe(FIRST);

        page.props.selectedProject = null;
    });

    it("names no project while the tab chose none", () => {
        expect(headersOfNextVisit()).toEqual({});
    });

    it("drops the visits under way, then opens the same page at its start under the new choice", () => {
        window.history.replaceState(null, "", "/tasks?cursor=abc");

        useProject().choose(SECOND);

        expect(calls).toEqual(["cancelAll", "visit"]);
        expect(visits).toEqual(["/tasks"]);
        expect(headersOfNextVisit()).toEqual({ "X-Journal-Project": SECOND });
        expect(window.location.search).toBe("?cursor=abc");
    });

    it("opens the section's list when the open record is not in the chosen project", () => {
        window.history.replaceState(null, "", "/documents/docs/2");
        visits.length = 0;

        useProject().choose(FIRST);
        const isHandled = refusal?.({ status: 404 });

        expect(isHandled).toBe(false);
        expect(visits).toEqual(["/documents/docs/2", "/documents"]);
    });

    it("reads a page again when the server drew it for another choice than the tab's", () => {
        calls.length = 0;

        arriveAt(null);
        arriveAt(FIRST);

        expect(calls).toEqual(["reload"]);
    });

    it("makes the project a link names the tab's choice", () => {
        headersOfNextVisit(projectHeaders(SECOND));

        expect(headersOfNextVisit()).toEqual({ "X-Journal-Project": SECOND });
        expect(projectHeaders(null)).toEqual({});
    });

    it("forgets a choice that is no longer listed, and All projects names no header", () => {
        handlers.navigate({ detail: { page: { props: { projects: [], selectedProject: null } } } });

        expect(headersOfNextVisit()).toEqual({});
    });
});
