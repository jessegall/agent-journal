import { beforeEach, expect, test, vi } from "vitest";
import { router } from "@inertiajs/vue3";
import { useRouterMiddleware, type RouterHandlers, type RouterMiddleware } from "./routerMiddleware";

type Listener = (event: { detail: unknown }) => unknown;

const listeners = vi.hoisted(() => [] as { name: string; listener: Listener }[]);
const inertiaVisit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: {
        visit: inertiaVisit,
        on: (name: string, listener: Listener) => {
            const entry = { name, listener };
            listeners.push(entry);

            return () => void listeners.splice(listeners.indexOf(entry), 1);
        },
    },
}));

beforeEach(() => {
    listeners.splice(0);
    inertiaVisit.mockReset();
    router.visit = inertiaVisit;
});

function middlewareWith(handlers: RouterHandlers) {
    return { handlers: () => handlers };
}

function fire(name: string, detail: unknown): unknown[] {
    return listeners.filter((entry) => entry.name === name).map(({ listener }) => listener({ detail }));
}

test("each middleware gets the details of the events it handles, in the order of the list", () => {
    const calls: string[] = [];

    useRouterMiddleware([
        middlewareWith({ start: ({ visit }) => void calls.push(`first ${visit.id}`) }),
        middlewareWith({
            start: ({ visit }) => void calls.push(`second ${visit.id}`),
            finish: () => void calls.push("finish"),
        }),
    ]);

    fire("start", { visit: { id: "7" } });

    expect(calls).toEqual(["first 7", "second 7"]);
});

test("a middleware stops an event by giving back false", () => {
    useRouterMiddleware([middlewareWith({ httpException: () => false })]);

    expect(fire("httpException", {})).toEqual([false]);
});

test("taking the list off leaves no listener", () => {
    const remove = useRouterMiddleware([middlewareWith({ start: () => undefined, finish: () => undefined })]);

    expect(listeners).toHaveLength(2);

    remove();

    expect(listeners).toHaveLength(0);
});

/** A middleware that adds its name to the header of the visit. */
function naming(name: string): RouterMiddleware {
    return {
        visit: ({ href, options }, next) =>
            next({ href, options: { ...options, headers: { by: `${options.headers?.by ?? ""}${name}` } } }),
    };
}

test("a visit passes every middleware in the order of the list before Inertia sees it", () => {
    useRouterMiddleware([naming("a"), {}, naming("b")]);

    router.visit("/there", { replace: true });

    expect(inertiaVisit).toHaveBeenCalledExactlyOnceWith("/there", { replace: true, headers: { by: "ab" } });
});

test("a middleware stops a visit by not handing it on", () => {
    useRouterMiddleware([{ visit: () => undefined }, naming("b")]);

    router.visit("/there");

    expect(inertiaVisit).not.toHaveBeenCalled();
});

test("taking the list off gives Inertia its own visit back", () => {
    useRouterMiddleware([naming("a")])();

    router.visit("/there");

    expect(inertiaVisit).toHaveBeenCalledExactlyOnceWith("/there");
});
