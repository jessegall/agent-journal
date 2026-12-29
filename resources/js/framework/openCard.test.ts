// @vitest-environment happy-dom
import { beforeEach, expect, it, vi } from "vitest";
import type { PendingVisit } from "@inertiajs/core";

type Listener = (event: { detail: { visit: PendingVisit } }) => void;

let askBefore: Listener;
const page: { props: Record<string, unknown> } = { props: {} };

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { visit: vi.fn(), on: (_name: string, listener: Listener) => ((askBefore = listener), () => undefined) },
}));

const { useRouterMiddleware } = await import("./routerMiddleware");
const { CARD_HEADER, OpenCardMiddleware } = await import("./openCard");

useRouterMiddleware([new OpenCardMiddleware()]);

const LIST = { owner: "Test", path: "components/panel/AgentsPanel" };
const AGENT = { owner: "Test", path: "components/panel/AgentPanel" };

const CARDS = [
    { key: "agents", place: "tabs", href: "http://localhost:3000/pages/1/agents", component: LIST },
    { key: "guests", place: "window", href: "http://localhost:3000/pages/1/guests", component: LIST },
];

function headerOf(path: string, given: Partial<PendingVisit> = {}): unknown {
    const url = new URL(path, "http://localhost:3000");
    const visit = {
        url,
        method: "get",
        only: [],
        except: [],
        reset: [],
        headers: {},
        ...given,
    } as unknown as PendingVisit;

    askBefore({ detail: { visit } });

    return visit.headers[CARD_HEADER];
}

beforeEach(() => {
    page.props = { cards: CARDS, panel: { openKey: "agents", component: LIST } };
});

it("names the open tab on each read of the page and on what the viewer does there", () => {
    expect(headerOf("/pages/1", { only: ["panel"] })).toBe("agents");
    expect(headerOf("/cards/agents/place", { method: "post" })).toBe("agents");
});

it("names a tab that is being opened, and nothing for another page or a card that is no tab", () => {
    page.props = { cards: CARDS, panel: {} };

    expect(headerOf("/pages/1/agents")).toBe("agents");
    expect(headerOf("/pages/1/guests")).toBeUndefined();
    expect(headerOf("/pages/2")).toBeUndefined();
});

it("leaves the tab behind when the viewer opens another page or closes the panel", () => {
    expect(headerOf("/pages/1/tasks")).toBeUndefined();
    expect(headerOf("/pages/1")).toBeUndefined();
});

it("names no card while the panel shows a page of its own under the card's tab", () => {
    page.props = { cards: CARDS, panel: { openKey: "agents", component: AGENT } };

    expect(headerOf("/chats/1/messages", { method: "post" })).toBeUndefined();
    expect(headerOf("/pages/1/agents/7", { only: ["panel"] })).toBeUndefined();
});
