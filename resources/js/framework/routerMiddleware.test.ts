import { beforeEach, expect, test, vi } from "vitest";
import { useRouterMiddleware, type RouterHandlers } from "./routerMiddleware";

type Listener = (event: { detail: unknown }) => unknown;

const listeners = vi.hoisted(() => [] as { name: string; listener: Listener }[]);

vi.mock("@inertiajs/vue3", () => ({
    router: {
        on: (name: string, listener: Listener) => {
            const entry = { name, listener };
            listeners.push(entry);

            return () => void listeners.splice(listeners.indexOf(entry), 1);
        },
    },
}));

beforeEach(() => void listeners.splice(0));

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
