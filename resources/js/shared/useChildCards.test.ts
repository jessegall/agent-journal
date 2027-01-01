// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive, ref, unref, type Ref } from "vue";
import type { CardPlace, ChildCardData } from "@/generated/types/core";

type Asked = { detail: { visit: object }; preventDefault: () => void };

let askBefore: (event: Asked) => void;
const page = reactive<{ props: { panel?: { openKey?: string } }; url: string }>({ props: {}, url: "/pages/1" });
const router = {
    visit: vi.fn((_href: string, { onFinish }: { onFinish?: () => void }) => onFinish?.()),
    replace: vi.fn(),
    on: (_name: string, listener: (event: Asked) => void) => {
        askBefore = listener;

        return () => undefined;
    },
};

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router }));

const { useChildCards } = await import("./useChildCards");

function cardOf(key: string, opensWithPage = false, place: CardPlace = "button"): ChildCardData {
    return {
        key,
        label: key,
        icon: "agents",
        href: `http://localhost:3000/pages/1/${key}`,
        component: { owner: null, path: "" },
        isInMenu: false,
        opensWithPage,
        place,
    };
}

/** The cards of a page as the page draws them: the keys of the open ones, and what opens and closes one. */
function cardsOf(given: ChildCardData[] | Ref<ChildCardData[]>) {
    const cards = () => unref(given);
    let opened!: ReturnType<typeof useChildCards>;

    mount(
        defineComponent({
            setup() {
                opened = useChildCards(cards, () => "/pages/1");

                return () => h("div");
            },
        }),
    );

    return {
        ...opened,
        openKeys: () =>
            cards()
                .filter(opened.isOpen)
                .map(({ key }) => key),
    };
}

function ask(path: string, given: object = {}): boolean {
    const preventDefault = vi.fn();
    const url = new URL(path, window.location.origin);
    const visit = { url, method: "get", only: [], except: [], reset: [], prefetch: false, async: false, ...given };

    askBefore({ detail: { visit }, preventDefault });

    return preventDefault.mock.calls.length > 0;
}

beforeEach(() => {
    sessionStorage.clear();
    page.url = "/pages/1";
    page.props = {};
    router.visit.mockClear();
    router.replace.mockReset();
});

it("opens a card over the page for a visit to its address, one at a time, and closes it for any other visit", () => {
    const shown = cardsOf([cardOf("agents"), cardOf("guests")]);

    expect(ask("/pages/1/agents")).toBe(true);
    expect(shown.openKeys()).toEqual(["agents"]);

    expect(ask("/pages/1/guests")).toBe(true);
    expect(shown.openKeys()).toEqual(["guests"]);
    expect(router.visit).not.toHaveBeenCalled();

    expect(ask("/pages/1/guests", { only: ["items"] })).toBe(false);
    expect(shown.openKeys()).toEqual(["guests"]);

    expect(ask("/pages/1/guests/7")).toBe(false);
    expect(shown.openKeys()).toEqual([]);
});

it("closes the panel beside the page before the card opens", () => {
    page.url = "/pages/1/guests/7";
    const shown = cardsOf([cardOf("guests")]);

    ask("/pages/1/guests");

    expect(router.visit).toHaveBeenCalledExactlyOnceWith("/pages/1", expect.anything());
    expect(shown.openKeys()).toEqual(["guests"]);
});

it("opens the card the address names, and takes it out of the address once it closes", async () => {
    page.url = "/pages/1?card=guests";
    const shown = cardsOf([cardOf("agents"), cardOf("guests", true)]);

    expect(shown.openKeys()).toEqual(["guests"]);

    shown.setOpen(cardOf("guests"), false);
    await nextTick();

    expect(router.replace).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({ url: "/pages/1" }));
});

it("opens a window the address named only once, also when the page reads its cards again or draws them anew", async () => {
    page.url = "/pages/1?card=agents";
    const cards = ref([cardOf("agents", true, "window")]);
    router.replace.mockImplementation(({ url, props }) => {
        page.url = url;
        cards.value = props({ cards: cards.value }).cards;
    });

    const shown = cardsOf(cards);

    expect(shown.openKeys()).toEqual(["agents"]);

    shown.setOpen(cardOf("agents", true, "window"), false);
    cards.value = [cardOf("agents", false, "window")];
    await nextTick();

    expect(shown.openKeys()).toEqual([]);
    expect(cardsOf(cards).openKeys()).toEqual([]);
});

it("keeps a card that is a window open for any other visit, and beside a card under its button", () => {
    const shown = cardsOf([cardOf("agents", false, "window"), cardOf("guests")]);

    expect(ask("/pages/1/agents")).toBe(true);
    ask("/pages/1/guests");

    expect(shown.openKeys()).toEqual(["agents", "guests"]);

    ask("/pages/2");

    expect(shown.openKeys()).toEqual(["agents"]);

    shown.setOpen(cardOf("agents", false, "window"), false);

    expect(shown.openKeys()).toEqual([]);
});

it("leaves the address of a card that is a tab to the panel, also when the page opens with it", () => {
    const shown = cardsOf([cardOf("agents", true, "tabs")]);

    expect(ask("/pages/1/agents")).toBe(false);
    expect(shown.openKeys()).toEqual([]);
});

it("opens a tab again after the page was read anew, and not once the viewer went to another page", async () => {
    const tab = cardOf("agents", false, "tabs");

    page.props = { panel: { openKey: "agents" } };
    cardsOf([tab]);

    page.props = {};
    cardsOf([tab]);
    expect(router.visit).toHaveBeenCalledExactlyOnceWith(tab.href, expect.objectContaining({ replace: true }));

    router.visit.mockClear();
    ask("/pages/2");
    cardsOf([tab]);
    expect(router.visit).not.toHaveBeenCalled();
});

it("keeps a card open that the viewer moves in another window of the browser, and opens none that was closed", async () => {
    const cards = ref([cardOf("agents"), cardOf("guests")]);
    const shown = cardsOf(cards);

    ask("/pages/1/agents");
    cards.value = [cardOf("agents", false, "window"), cardOf("guests", false, "window")];
    await nextTick();
    expect(shown.openKeys()).toEqual(["agents"]);

    cards.value = [cardOf("agents"), cardOf("guests")];
    await nextTick();
    expect(shown.openKeys()).toEqual(["agents"]);

    ask("/pages/2");
    expect(shown.openKeys()).toEqual([]);
});
