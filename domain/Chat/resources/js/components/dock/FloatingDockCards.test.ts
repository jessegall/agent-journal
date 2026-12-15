// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { nextTick } from "vue";

const reloads: Array<{ headers: Record<string, string>; onSuccess: () => void }> = [];
const props: { floatingDockItems?: Array<{ key: string }> } = {};

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props }) }));
vi.mock("@shared/automaticRequests", () => ({ reloadAutomatically: (options: never) => reloads.push(options) }));
vi.mock("@shared/protectedView", () => ({ isRevealed: () => true, onPurge: () => undefined }));
vi.mock("./FloatingDockCard.vue", () => ({ default: { template: "<div />" } }));

const { default: FloatingDockCards } = await import("./FloatingDockCards.vue");
const { useFloatingDockItems } = await import("../../composables/useFloatingDockItems");

it("drops only the cards its own opening asked for, and ignores an opening that was replaced", async () => {
    const windows = useFloatingDockItems();
    windows.undock("a");
    mount(FloatingDockCards);
    windows.undock("b");
    await nextTick();

    expect(reloads.map((reload) => reload.headers["X-Floating-Dock-Items"])).toEqual(["a", "a,b"]);

    props.floatingDockItems = [{ key: "a" }];
    reloads[0].onSuccess();
    expect(windows.floating.value.map((item) => item.key)).toEqual(["a", "b"]);

    reloads[1].onSuccess();
    expect(windows.floating.value.map((item) => item.key)).toEqual(["a"]);
});
