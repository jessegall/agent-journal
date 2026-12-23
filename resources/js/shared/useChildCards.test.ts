// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive, type Ref } from "vue";
import type { ChildCardData } from "@/generated/types/core";

type Asked = { detail: { visit: object }; preventDefault: () => void };

let askBefore: (event: Asked) => void;
const page = reactive({ props: {}, url: "/pages/1" });
const router = {
    visit: vi.fn((_href: string, { onFinish }: { onFinish: () => void }) => onFinish()),
    replace: vi.fn(),
    on: (_name: string, listener: (event: Asked) => void) => {
        askBefore = listener;

        return () => undefined;
    },
};

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router }));

const { useChildCards } = await import("./useChildCards");

function cardOf(key: string, opensWithPage = false): ChildCardData {
    return {
        key,
        label: key,
        icon: "agents",
        href: `http://localhost:3000/pages/1/${key}`,
        component: { owner: null, path: "" },
        staysOnPhone: true,
        opensWithPage,
    };
}

function openKeyOf(cards: ChildCardData[]): Ref<string | null> {
    let openKey!: Ref<string | null>;

    mount(
        defineComponent({
            setup() {
                ({ openKey } = useChildCards(
                    () => cards,
                    () => "/pages/1",
                ));

                return () => h("div");
            },
        }),
    );

    return openKey;
}

function ask(path: string, given: object = {}): boolean {
    const preventDefault = vi.fn();
    const url = new URL(path, window.location.origin);
    const visit = { url, method: "get", only: [], except: [], reset: [], prefetch: false, async: false, ...given };

    askBefore({ detail: { visit }, preventDefault });

    return preventDefault.mock.calls.length > 0;
}

beforeEach(() => {
    page.url = "/pages/1";
    router.visit.mockClear();
    router.replace.mockClear();
});

it("opens a card over the page for a visit to its address, one at a time, and closes it for any other visit", () => {
    const openKey = openKeyOf([cardOf("agents"), cardOf("guests")]);

    expect(ask("/pages/1/agents")).toBe(true);
    expect(openKey.value).toBe("agents");

    expect(ask("/pages/1/guests")).toBe(true);
    expect(openKey.value).toBe("guests");
    expect(router.visit).not.toHaveBeenCalled();

    expect(ask("/pages/1/guests", { only: ["items"] })).toBe(false);
    expect(openKey.value).toBe("guests");

    expect(ask("/pages/1/guests/7")).toBe(false);
    expect(openKey.value).toBeNull();
});

it("closes the panel beside the page before the card opens", () => {
    page.url = "/pages/1/guests/7";
    const openKey = openKeyOf([cardOf("guests")]);

    ask("/pages/1/guests");

    expect(router.visit).toHaveBeenCalledExactlyOnceWith("/pages/1", expect.anything());
    expect(openKey.value).toBe("guests");
});

it("opens the card the address names, and takes it out of the address once it closes", async () => {
    page.url = "/pages/1?card=guests";
    const openKey = openKeyOf([cardOf("agents"), cardOf("guests", true)]);

    expect(openKey.value).toBe("guests");

    openKey.value = null;
    await nextTick();

    expect(router.replace).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({ url: "/pages/1" }));
});
