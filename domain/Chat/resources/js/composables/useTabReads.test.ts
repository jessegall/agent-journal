// @vitest-environment happy-dom
import { effectScope, nextTick, reactive, ref } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";

type Reload = { only: string[]; onSuccess: () => void; onFinish: () => void };

const reloads: Reload[] = [];

vi.mock("@inertiajs/vue3", () => ({ usePage: () => reactive({ url: "/chats", props: {} }) }));
vi.mock("@shared/automaticRequests", () => ({ reloadAutomatically: (options: Reload) => reloads.push(options) }));
vi.mock("@shared/tabProps", () => ({ dropFromTab: () => undefined }));

const { useTabReads } = await import("./useTabReads");

const shown = ref<string[]>([]);
const held = ref<string[]>([]);
let scope = effectScope();

beforeEach(() => {
    vi.useFakeTimers();
    reloads.length = 0;
    shown.value = ["a"];
    held.value = [];
    scope = effectScope();
    scope.run(() => useTabReads([{ name: "chats", shownKeys: () => shown.value, heldKeys: () => held.value }]));
});

afterEach(() => {
    scope.stop();
    setHidden(false);
    vi.useRealTimers();
});

function setHidden(isHidden: boolean): void {
    Object.defineProperty(document, "hidden", { configurable: true, value: isHidden });
    document.dispatchEvent(new Event("visibilitychange"));
}

it("reads again after a moment what could not be read, each time a little later", () => {
    reloads[0].onFinish();
    vi.advanceTimersByTime(999);

    expect(reloads).toHaveLength(1);

    vi.advanceTimersByTime(1);

    expect(reloads).toHaveLength(2);
    expect(reloads[1].only).toEqual(["chats.a"]);

    vi.advanceTimersByTime(10_000);

    expect(reloads).toHaveLength(2);

    reloads[1].onFinish();
    vi.advanceTimersByTime(1000);

    expect(reloads).toHaveLength(2);

    vi.advanceTimersByTime(1000);

    expect(reloads).toHaveLength(3);
});

it("reads nothing again once it was read, once it no longer shows, or once the page is left", async () => {
    reloads[0].onSuccess();
    reloads[0].onFinish();
    vi.advanceTimersByTime(10_000);

    expect(reloads).toHaveLength(1);

    shown.value = ["b"];
    await nextTick();
    reloads[1].onFinish();
    shown.value = [];
    await nextTick();
    vi.advanceTimersByTime(10_000);

    expect(reloads).toHaveLength(2);

    shown.value = ["c"];
    await nextTick();
    reloads[2].onFinish();
    scope.stop();
    vi.advanceTimersByTime(10_000);

    expect(reloads).toHaveLength(3);
});

it("leaves alone what keeps failing, until something else shows", async () => {
    for (let read = 0; read < 10; read += 1) {
        reloads[read]?.onFinish();
        vi.advanceTimersByTime(10_000);
    }

    expect(reloads).toHaveLength(5);

    shown.value = ["a", "b"];
    await nextTick();

    expect(reloads).toHaveLength(6);
    expect(reloads[5].only).toEqual(["chats.a", "chats.b"]);
});

it("reads nothing again while the tab is hidden, and once when somebody looks", () => {
    reloads[0].onFinish();
    setHidden(true);
    vi.advanceTimersByTime(60_000);

    expect(reloads).toHaveLength(1);

    setHidden(false);

    expect(reloads).toHaveLength(2);

    setHidden(true);
    setHidden(false);

    expect(reloads).toHaveLength(2);
});
