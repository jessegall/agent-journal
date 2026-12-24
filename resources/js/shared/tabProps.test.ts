import { beforeEach, expect, it, vi } from "vitest";

const replace = vi.fn();
const page = { liveProps: {}, scrollProps: {} };

vi.mock("@inertiajs/vue3", () => ({ router: { replace }, usePage: () => page }));

const { belongsToTab, dropFromTab, keepWithTab, readsTab } = await import("./tabProps");

beforeEach(() => replace.mockClear());

it("knows the props of the tab and the values in them", () => {
    keepWithTab("openChats");

    expect(belongsToTab("openChats.a.label")).toBe(true);
    expect(belongsToTab("tasks")).toBe(false);
    expect(readsTab(["openChats.a"])).toBe(true);
    expect(readsTab(["openChats.a", "tasks"])).toBe(false);
    expect(readsTab()).toBe(false);
});

it("forgets a value with everything that would read it again", () => {
    page.liveProps = { "openChats.a.label": 1, "openChats.ab.label": 2, tasks: 3 };
    page.scrollProps = { "openChats.a.entries": 1 };

    dropFromTab([]);
    expect(replace).not.toHaveBeenCalled();

    dropFromTab(["openChats.a"]);

    const [{ props, liveProps, scrollProps }] = replace.mock.calls[0] as never[];
    const kept = (props as (held: object) => object)({ openChats: { a: 1, ab: 2 }, tasks: [] });

    expect(kept).toEqual({ openChats: { ab: 2 }, tasks: [] });
    expect(liveProps).toEqual({ "openChats.ab.label": 2, tasks: 3 });
    expect(scrollProps).toEqual({});
});
