// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";

vi.mock("@inertiajs/vue3", () => ({ router: { reload: vi.fn(), replace: vi.fn(), visit: vi.fn() } }));

const { useChatScroll } = await import("./useChatScroll");

enableAutoUnmount(afterEach);

/** A chat that shows message m1, with its search above it or a field of another kind. */
function chatWith(field: Record<string, string>) {
    let scroll!: ReturnType<typeof useChatScroll>;
    const list = ref<HTMLElement | null>(null);

    const page = mount(
        defineComponent({
            setup() {
                scroll = useChatScroll({
                    chatKey: () => "c1",
                    entryWindow: () => ({ openedAtKey: null }) as never,
                    entries: () => [],
                    isAtEnd: ref(true),
                    messageLog: list,
                    shownText: () => "",
                    joinedIds: ref(new Set<string>()),
                });

                return () => [
                    h("div", field, [h("input")]),
                    h("div", { ref: list }, [h("article", { id: "message-m1", tabindex: "0" })]),
                ];
            },
        }),
        { attachTo: document.body },
    );

    page.find("input").element.focus();
    page.find("article").element.scrollIntoView = vi.fn();

    return { page, scroll };
}

it("leaves the focus in the search that jumps to a message", () => {
    const { page, scroll } = chatWith({ "data-chat-search": "" });

    scroll.showMessage("m1");

    expect(page.find("article").element.scrollIntoView).toHaveBeenCalled();
    expect(document.activeElement).toBe(page.find("input").element);
});

it("gives the message the focus when anything else goes to it", () => {
    const { page, scroll } = chatWith({});

    scroll.showMessage("m1");

    expect(document.activeElement).toBe(page.find("article").element);
});
