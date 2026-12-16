// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { afterEach, expect, it, vi } from "vitest";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: unknown) => ({ post: (url: string, options: unknown) => post(url, data, options) }),
}));
vi.mock("@generated/routes/chats", () => ({ read: (key: string) => ({ url: `/chats/${key}/read` }) }));

const { useReadReceipts } = await import("./useReadReceipts");

function host(key = "c1") {
    let shown: ReturnType<typeof useReadReceipts>["show"] = () => undefined;
    const Host = defineComponent({
        setup() {
            shown = useReadReceipts(() => key).show;

            return () => h("div");
        },
    });

    mount(Host);

    return (ids: string[]) => shown(ids);
}

afterEach(() => {
    vi.useRealTimers();
    post.mockReset();
});

it("sends the messages shown in one background request", async () => {
    vi.useFakeTimers();
    const show = host();

    show(["a"]);
    show(["a", "b"]);
    await vi.advanceTimersByTimeAsync(300);

    expect(post).toHaveBeenCalledTimes(1);
    expect(post.mock.calls[0][0]).toBe("/chats/c1/read");
    expect(post.mock.calls[0][1]).toEqual({ messages: ["a", "b"] });
    expect(post.mock.calls[0][2]).toMatchObject({ async: true });
});

it("sends nothing while the page is not looked at, and sends when it is", async () => {
    vi.useFakeTimers();
    const visibility = vi.spyOn(document, "visibilityState", "get").mockReturnValue("hidden");
    const show = host();

    show(["a"]);
    await vi.advanceTimersByTimeAsync(300);
    expect(post).not.toHaveBeenCalled();

    visibility.mockReturnValue("visible");
    document.dispatchEvent(new Event("visibilitychange"));
    await vi.advanceTimersByTimeAsync(300);

    expect(post).toHaveBeenCalledTimes(1);
    visibility.mockRestore();
});

it("tells a message once it was taken, and again after a failure", async () => {
    vi.useFakeTimers();
    const show = host();

    show(["a"]);
    await vi.advanceTimersByTimeAsync(300);
    post.mock.calls[0][2].onSuccess();
    post.mock.calls[0][2].onFinish();
    show(["a"]);
    await vi.advanceTimersByTimeAsync(300);
    expect(post).toHaveBeenCalledTimes(1);

    show(["b"]);
    await vi.advanceTimersByTimeAsync(300);
    post.mock.calls[1][2].onError();
    post.mock.calls[1][2].onFinish();
    show(["b"]);
    await vi.advanceTimersByTimeAsync(300);

    expect(post).toHaveBeenCalledTimes(3);
    expect(post.mock.calls[2][1]).toEqual({ messages: ["b"] });
});
