// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { ChildCardBadgeData, ChildCardData } from "@/generated/types/core";

type Read = { only: string[]; onHttpException: () => unknown };

const reload = vi.fn((_read: Read) => undefined);
const replaceProp = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/pages/1" }),
    router: { on: () => () => undefined, reload, replaceProp },
    http: { onRequest: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@layouts/pageComponents", () => ({
    pageComponent: () => defineComponent({ props: ["names"], setup: (props) => () => h("p", props.names.join(", ")) }),
}));

const { default: ChildCards } = await import("./ChildCards.vue");

function cardOf(key: string, given: Partial<ChildCardData> = {}): ChildCardData {
    return {
        key,
        label: key,
        icon: "agents",
        href: `/pages/1/${key}`,
        component: { owner: null, path: "" },
        staysOnPhone: true,
        opensWithPage: false,
        ...given,
    };
}

function badgeOf(given: Partial<ChildCardBadgeData> = {}): ChildCardBadgeData {
    return { count: 0, needsViewer: false, isHidden: false, ...given };
}

function draw(cards: ChildCardData[], badges: Record<string, ChildCardBadgeData>) {
    return mount(ChildCards, { props: { cards, badges, contents: {}, pageHref: "/pages/1" }, attachTo: document.body });
}

beforeEach(() => {
    reload.mockClear();
    replaceProp.mockClear();
});

afterEach(() => (document.body.innerHTML = ""));

it("draws a button for each card with something to show, with its number and its mark", () => {
    const shown = draw([cardOf("agents"), cardOf("guests"), cardOf("empty")], {
        agents: badgeOf({ count: 3, needsViewer: true }),
        guests: badgeOf(),
        empty: badgeOf({ isHidden: true }),
    });

    expect(shown.findAll("[data-child-card]").map((card) => card.attributes("data-child-card"))).toEqual([
        "agents",
        "guests",
    ]);

    const [agents, guests] = shown.findAll("[data-child-card-button]");

    expect(agents.get("[data-child-card-count]").text()).toBe("3");
    expect(agents.find("[data-child-card-mark]").exists()).toBe(true);
    expect(agents.attributes("aria-label")).toContain("3");
    expect(guests.find("[data-child-card-count]").exists()).toBe(false);
    expect(guests.find("[data-child-card-mark]").exists()).toBe(false);
});

it("reads what a card holds as it opens, shows it, and lets go of it as it closes", async () => {
    const shown = draw([cardOf("guests")], { guests: badgeOf() });

    expect(reload).not.toHaveBeenCalled();

    await shown.get("[data-child-card-button]").trigger("click");

    expect(reload.mock.lastCall?.[0].only).toEqual(["cardContents.guests"]);

    await shown.setProps({ contents: { guests: { names: ["Ada", "Bob"] } } });

    expect(document.querySelector("[data-child-card-content]")?.textContent).toContain("Ada, Bob");

    await shown.get("[data-child-card-button]").trigger("click");

    expect(document.querySelector("[data-child-card-content]")).toBeNull();
    expect(replaceProp.mock.lastCall?.[0]).toBe("cardContents.guests");
});

it("opens a card without a button of its own when the address of the page names it", () => {
    draw([cardOf("empty", { opensWithPage: true })], { empty: badgeOf({ isHidden: true }) });

    expect(document.querySelector("[data-child-card-content]")).not.toBeNull();
    expect(reload.mock.lastCall?.[0].only).toEqual(["cardContents.empty"]);
});

it("says that a card could not be read, and reads it again when asked", async () => {
    draw([cardOf("guests", { opensWithPage: true })], { guests: badgeOf() });

    expect(reload.mock.lastCall?.[0].onHttpException()).toBe(false);
    await nextTick();

    const again = document.querySelector<HTMLElement>("[data-child-card-content] [data-panel-failed] button");

    again?.click();

    expect(reload).toHaveBeenCalledTimes(2);
});
