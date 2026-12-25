// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import FilterMenu from "./FilterMenu.vue";

const ALL = { label: "All", href: "?", isCurrent: true };

beforeEach(() => vi.stubGlobal("matchMedia", () => ({ matches: false })));

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    document.body.innerHTML = "";
});

function menu(groups: unknown[], owners: unknown = null) {
    return mount(FilterMenu, {
        attachTo: document.body,
        props: {
            filters: {
                choices: [
                    { ...ALL, isCurrent: false },
                    { label: "Open", href: "?filter=open", isCurrent: true },
                ],
                groups,
                owners,
                clearHref: "/tasks?",
                filterLabel: "Filter",
                removeLabel: "Remove filter",
            } as never,
        },
    });
}

it("draws no line above the first group of a list with nothing else to choose", async () => {
    const view = mount(FilterMenu, {
        attachTo: document.body,
        props: {
            filters: {
                choices: [],
                groups: [
                    { title: "Project", choices: [ALL] },
                    { title: "Who has it", choices: [{ ...ALL, label: "Anyone", href: "?holder=" }] },
                ],
                clearHref: "/notes?",
                filterLabel: "Filter",
                removeLabel: "Remove filter",
            } as never,
        },
    });

    await view.get("button").trigger("click");

    expect(document.querySelectorAll("[role=separator]")).toHaveLength(1);
});

it("names every filter that is on, and takes all of them off at once", async () => {
    const visit = vi.spyOn(router, "get").mockImplementation(() => undefined as never);

    const view = menu([
        {
            title: "Who has it",
            choices: [
                { ...ALL, isCurrent: false },
                { label: "Ada", href: "?holder=1", isCurrent: true },
            ],
        },
        { title: "Project", choices: [ALL, { label: "Website", href: "?project=1", isCurrent: false }] },
    ]);

    expect(view.get("[data-chosen-filter]").text()).toBe("Open · Ada");

    await view.get("[data-remove-filter]").trigger("click");

    expect(visit.mock.calls[0]?.[0]).toBe("/tasks?");
});

it("finds a chat by its own name or that of its agent, and names the chosen one", async () => {
    const visit = vi.spyOn(router, "get").mockImplementation(() => undefined as never);
    const chat = { icon: "speech", mark: null, isCurrent: false };

    const view = menu([], {
        title: "Chat",
        searchLabel: "Find a chat",
        allLabel: "All",
        choices: [
            { ...chat, label: "All chats", detail: null, icon: null, count: 3, href: "?" },
            { ...chat, label: "Spring stock", detail: "Wren", count: 2, href: "?chat=1", isCurrent: true },
            { ...chat, label: "Delivery days", detail: "Bolt", count: 1, href: "?chat=2" },
        ],
    });

    expect(view.get("[data-chosen-filter]").text()).toBe("Open · Spring stock");

    await view.get("button").trigger("click");
    (document.querySelector("[data-menu-submenu]") as HTMLElement).click();
    await nextTick();
    await nextTick();

    const field = document.querySelector("[data-menu-search] input") as HTMLInputElement;

    field.value = "bolt";
    field.dispatchEvent(new Event("input"));
    await nextTick();

    const choices = [...document.querySelectorAll<HTMLElement>("[data-owner-choice]")];

    expect(choices.map((choice) => choice.textContent?.replaceAll(/\s+/g, " ").trim())).toEqual([
        "Delivery days Bolt1",
    ]);

    choices[0]?.click();

    expect(visit.mock.calls.at(-1)?.[0]).toBe("?chat=2");
});

it("keeps many choices in a menu of their own, the first dozen shown and every other found by its words", async () => {
    const visit = vi.spyOn(router, "get").mockImplementation(() => undefined as never);
    const tags = Array.from({ length: 14 }, (_, at) => ({ label: `tag ${at}`, href: `?tag=${at}`, isCurrent: false }));
    const view = menu([{ title: "Tag", searchHint: "Find a tag", choices: [{ ...ALL, label: "All tags" }, ...tags] }]);

    await view.get("button").trigger("click");
    (document.querySelector("[data-filter-choices]") as HTMLElement).click();
    await nextTick();
    await nextTick();

    const field = document.querySelector("[data-menu-search] input") as HTMLInputElement;
    const shown = () =>
        [...document.querySelectorAll<HTMLElement>("[role=menuitemradio]")].filter((item) =>
            item.textContent?.includes("tag"),
        );

    expect(shown()).toHaveLength(13);

    field.value = "tag 13";
    field.dispatchEvent(new Event("input"));
    await nextTick();
    shown()[0]?.click();

    expect(visit.mock.calls.at(-1)?.[0]).toBe("?tag=13");
});
