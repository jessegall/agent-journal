// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

type Reload = { only: string[]; onFinish: () => void };

const reloads: Reload[] = [];
const page = reactive<{ url: string; props: Record<string, unknown> }>({ url: "/chats/1", props: {} });

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));
vi.mock("@shared/automaticRequests", () => ({ reloadAutomatically: (options: Reload) => reloads.push(options) }));
vi.mock("@shared/tabProps", () => ({ keepWithTab: () => undefined, dropFromTab: () => undefined }));
vi.mock("./FloatingDockCard.vue", () => ({
    default: { props: ["item"], template: `<div class="window">{{ item.key }}</div>` },
}));

const { default: FloatingDockCards } = await import("./FloatingDockCards.vue");
const { useFloatingDockItems } = await import("../../composables/useFloatingDockItems");

enableAutoUnmount(afterEach);

const windows = useFloatingDockItems();

function cardOf(key: string): { key: string; card: { title: string } } {
    return { key, card: { title: key } };
}

it("reads each card that floats once, and shows it on every page it goes to", async () => {
    windows.undock("a");

    const shown = mount(FloatingDockCards);

    windows.undock("b");
    await nextTick();

    expect(reloads.map(({ only }) => only)).toEqual([["floatingDockItems.a"], ["floatingDockItems.b"]]);

    page.props = { floatingDockItems: { a: cardOf("a"), b: cardOf("b") } };
    page.url = "/tasks";
    await nextTick();

    expect(shown.findAll(".window").map((card) => card.text())).toEqual(["a", "b"]);
    expect(reloads).toHaveLength(2);
});

it("closes the window of a card that is gone, and leaves one that was not read yet", async () => {
    mount(FloatingDockCards);

    page.props = { floatingDockItems: { a: null } };
    await nextTick();

    expect(windows.floating.value.map((item) => item.key)).toEqual(["b"]);
});
