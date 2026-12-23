// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import type { ChatEntryData } from "@generated/types/chat";

const CHAT = "01JAAAAAAAAAAAAAAAAAAAAAAA";
const post = vi.fn();
const observed: string[] = [];
let see: (ids: string[], isIntersecting?: boolean) => void;

vi.mock("@inertiajs/vue3", () => ({
    useHttp: (data: { messages: string[] }) => ({
        ...data,
        post(url: string) {
            post(url, this.messages);

            return Promise.resolve();
        },
    }),
}));

const { useMissedReplies } = await import("./useMissedReplies");

function entry(id: string, isMissed: boolean): ChatEntryData {
    return { id, isMissed } as ChatEntryData;
}

function chatWith(...entries: ChatEntryData[]) {
    const shown = ref(entries);
    const list = ref<HTMLElement | null>(null);
    const view = mount(
        defineComponent({
            setup() {
                useMissedReplies(
                    () => CHAT,
                    () => shown.value,
                    list,
                );

                return () =>
                    h(
                        "div",
                        { ref: list },
                        shown.value.map(({ id }) => h("p", { id: `message-${id}` })),
                    );
            },
        }),
        { attachTo: document.body },
    );

    return { view, shown };
}

beforeEach(() => {
    vi.useFakeTimers();
    observed.length = 0;
    post.mockClear();
    vi.stubGlobal(
        "IntersectionObserver",
        class {
            constructor(tell: (changes: unknown[]) => void) {
                see = (ids, isIntersecting = true) =>
                    tell(ids.map((id) => ({ target: document.getElementById(`message-${id}`), isIntersecting })));
            }

            observe(element: Element): void {
                observed.push(element.id);
            }

            disconnect(): void {}
        },
    );
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

describe("useMissedReplies", () => {
    it("watches only missed replies, and tells those that stood on the screen in one request", async () => {
        const { view } = chatWith(entry("a", true), entry("b", false), entry("c", true), entry("d", true));
        await nextTick();

        expect(new Set(observed)).toEqual(new Set(["message-a", "message-c", "message-d"]));

        see(["a", "c"]);
        vi.advanceTimersByTime(1000);

        expect(post).toHaveBeenCalledOnce();
        expect(post.mock.calls[0]?.[0]).toContain(`/chats/${CHAT}/read`);
        expect(post.mock.calls[0]?.[1]).toEqual(["a", "c"]);
        view.unmount();
    });

    it("tells nothing of a reply that only passed by", async () => {
        const { view } = chatWith(entry("a", true));
        await nextTick();

        see(["a"]);
        vi.advanceTimersByTime(200);
        see(["a"], false);
        vi.advanceTimersByTime(1000);

        expect(post).not.toHaveBeenCalled();
        view.unmount();
    });

    it("waits until the page is visible", async () => {
        const visibility = vi.spyOn(document, "visibilityState", "get").mockReturnValue("hidden");
        const { view } = chatWith(entry("a", true));
        await nextTick();

        see(["a"]);
        vi.advanceTimersByTime(1000);
        expect(post).not.toHaveBeenCalled();

        visibility.mockReturnValue("visible");
        document.dispatchEvent(new Event("visibilitychange"));
        vi.advanceTimersByTime(1000);

        expect(post).toHaveBeenCalledOnce();
        view.unmount();
    });
});
