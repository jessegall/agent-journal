// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    useHttp: (data: { messages: string[] }) => ({
        ...data,
        post(url: string) {
            return post(url, this.messages) ?? Promise.resolve();
        },
    }),
}));

const { useReadLines } = await import("./useReadLines");

describe("useReadLines", () => {
    let chat = "one";
    let isHidden = false;

    function lines() {
        let note!: (id: string) => void;
        const view = mount(
            defineComponent(() => {
                note = useReadLines(() => chat);

                return () => h("div");
            }),
        );

        return { note, view };
    }

    const told = () => post.mock.calls.map(([url, ids]) => [String(url).split("/")[2], ids]);

    beforeEach(() => {
        vi.useFakeTimers();
        post.mockReset();
        chat = "one";
        isHidden = false;
        vi.spyOn(document, "hidden", "get").mockImplementation(() => isHidden);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it("tells the lines that come close together in one request", () => {
        const { note } = lines();

        note("a");
        vi.advanceTimersByTime(200);
        note("b");
        vi.advanceTimersByTime(1000);
        note("c");
        vi.advanceTimersByTime(1000);

        expect(told()).toEqual([
            ["one", ["a", "b"]],
            ["one", ["c"]],
        ]);
    });

    it("waits while nobody looks at the page", () => {
        const { note } = lines();

        isHidden = true;
        note("a");
        vi.advanceTimersByTime(60_000);

        expect(post).not.toHaveBeenCalled();

        isHidden = false;
        document.dispatchEvent(new Event("visibilitychange"));
        vi.advanceTimersByTime(1000);

        expect(told()).toEqual([["one", ["a"]]]);
    });

    it("tells what is left as the chat closes, and keeps the lines of two chats apart", () => {
        const { note, view } = lines();

        note("a");
        chat = "two";
        note("b");
        view.unmount();

        expect(told()).toEqual([
            ["one", ["a"]],
            ["two", ["b"]],
        ]);
    });
});
