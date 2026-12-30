// @vitest-environment happy-dom
import { beforeEach, expect, it, vi } from "vitest";
import type { VisitOptions } from "@inertiajs/core";

type VisitPage = Parameters<NonNullable<VisitOptions["onBeforeUpdate"]>>[0];

const page: { props: Record<string, unknown> } = { props: {} };
const sent = vi.fn<(options: VisitOptions) => void>();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { visit: vi.fn(), on: () => () => undefined },
}));

const { SHOWN_ITEMS_HEADER, ShownItemsMiddleware, digestOf } = await import("./shownItems");

const LONG = "x".repeat(60);

function row(id: string, state = "open"): Record<string, unknown> {
    return { id, state, text: LONG };
}

function digest(item: unknown): string {
    return digestOf(JSON.stringify(item));
}

function ask(options: VisitOptions): VisitOptions {
    new ShownItemsMiddleware().visit({ href: "/rows", options }, ({ options: passed }) => sent(passed));

    return sent.mock.calls.at(-1)![0];
}

function digestsIn(options: VisitOptions): string[] {
    return (options.headers?.[SHOWN_ITEMS_HEADER] ?? "").split(",").filter(Boolean);
}

beforeEach(() => {
    sent.mockClear();
    page.props = { rows: { items: [row("a"), row("b")], total: 2 }, others: [row("c")] };
});

it("takes the digest the server takes, also of letters with marks", () => {
    expect(digest({ id: "a", text: `Één / twee "drie" … ${LONG}` })).toBe("3acd1be6be2df8f0");
});

it("names the items of the lists that are read again, and of no other value", () => {
    expect(digestsIn(ask({ only: ["rows"] }))).toEqual([digest(row("a")), digest(row("b"))]);
    expect(digestsIn(ask({ only: ["childPage"] }))).toEqual([]);
    expect(digestsIn(ask({}))).toEqual([]);
});

it("puts its own items back in the places of those that were left out, before the page hears of the answer", () => {
    const [first] = (page.props.rows as { items: object[] }).items;
    const heard = vi.fn();
    const { onBeforeUpdate } = ask({ only: ["rows"], onBeforeUpdate: heard });
    const answer = { props: { rows: { items: [row("b", "done"), { $shown: digest(row("a")) }], total: 2 } } };

    onBeforeUpdate?.(answer as unknown as VisitPage);

    expect(answer.props.rows.items).toEqual([row("b", "done"), row("a")]);
    expect(answer.props.rows.items[1]).toBe(first);
    expect(heard).toHaveBeenCalledOnce();
});

it("shows exactly the list of the server when items are gone, moved, new or found by a search", () => {
    const before = ["a", "b", "c", "d"].map((id) => row(id));
    const lists = [[row("d"), row("a")], [row("e"), ...before], [row("b", "done")], [], [...before].reverse()];

    for (const list of lists) {
        page.props = { rows: before };

        const { onBeforeUpdate, ...options } = ask({ only: ["rows"] });
        const claimed = digestsIn(options);
        const short = list.map((item) => (claimed.includes(digest(item)) ? { $shown: digest(item) } : item));
        const answer = { props: { rows: short } };

        onBeforeUpdate?.(answer as unknown as VisitPage);

        expect(answer.props.rows).toEqual(list);
    }
});

it("puts back the item it named, also when the page changed while the answer was on its way", () => {
    const { onBeforeUpdate } = ask({ only: ["others"] });
    const answer = { props: { others: [{ $shown: digest(row("c")) }] } };

    page.props = { others: [row("c", "done")] };
    onBeforeUpdate?.(answer as unknown as VisitPage);

    expect(answer.props.others).toEqual([row("c")]);
});

it("looks into an item that changed, and into a value inside another", () => {
    const group = { label: "Languages", tools: [row("php"), row("ruby")] };

    page.props = { windows: { one: { groups: [group] } } };

    const { onBeforeUpdate, ...options } = ask({ only: ["windows.one.groups"] });
    const changed = { label: "Tools", tools: [{ $shown: digest(row("php")) }] };
    const answer = { props: { windows: { one: { groups: [changed] } } } };

    onBeforeUpdate?.(answer as unknown as VisitPage);

    expect(digestsIn(options)).toEqual([digest(group), digest(row("php")), digest(row("ruby"))]);
    expect(answer.props.windows.one.groups).toEqual([{ label: "Tools", tools: [row("php")] }]);
});

it("names at most 300 items, and none that is smaller than its digest", () => {
    page.props = { rows: Array.from({ length: 400 }, (_, place) => row(`row-${place}`)), small: [{ id: "a" }] };

    expect(digestsIn(ask({ only: ["rows"] }))).toHaveLength(300);
    expect(digestsIn(ask({ only: ["small"] }))).toEqual([]);
});
