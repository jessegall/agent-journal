// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref, shallowRef } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";

const messages = ref(["first"]);
let following: ReturnType<typeof useFollowBottom>["isFollowing"];

const List = defineComponent({
    setup() {
        const list = shallowRef<HTMLElement | null>(null);
        following = useFollowBottom(list, () => messages.value.length).isFollowing;

        return () => h("div", { ref: list, "data-list": "" }, messages.value.join(" "));
    },
});

function scrollList(element: HTMLElement, top: number): void {
    Object.defineProperty(element, "scrollHeight", { value: 1000, configurable: true });
    Object.defineProperty(element, "clientHeight", { value: 200, configurable: true });
    Object.defineProperty(element, "scrollTop", { value: top, configurable: true });
    element.dispatchEvent(new Event("scroll"));
}

afterEach(() => {
    vi.useRealTimers();
    messages.value = ["first"];
});

describe("useFollowBottom", () => {
    it("scrolls to the bottom when new content arrives while following", async () => {
        const view = mount(List, { attachTo: document.body });
        await nextTick();
        const element = view.find("[data-list]").element as HTMLElement;
        element.scrollTo = vi.fn();

        messages.value = [...messages.value, "second"];
        await nextTick();
        await nextTick();

        expect(element.scrollTo).toHaveBeenCalled();
    });

    it("stops following when the reader scrolls up, and follows again at the bottom", async () => {
        const view = mount(List, { attachTo: document.body });
        await nextTick();
        const element = view.find("[data-list]").element as HTMLElement;
        element.scrollTo = vi.fn();

        scrollList(element, 800);
        scrollList(element, 300);
        messages.value = [...messages.value, "second"];
        await nextTick();
        await nextTick();

        expect(following.value).toBe(false);
        expect(element.scrollTo).not.toHaveBeenCalled();

        scrollList(element, 800);

        expect(following.value).toBe(true);
    });

    it("keeps following while it glides down to new content", async () => {
        const view = mount(List, { attachTo: document.body });
        await nextTick();
        const element = view.find("[data-list]").element as HTMLElement;

        scrollList(element, 600);
        scrollList(element, 700);

        expect(following.value).toBe(true);
    });

    it("follows again after the pointer stays outside the list for thirty seconds", async () => {
        vi.useFakeTimers();
        const view = mount(List, { attachTo: document.body });
        await nextTick();
        const element = view.find("[data-list]").element as HTMLElement;

        scrollList(element, 800);
        scrollList(element, 300);
        element.dispatchEvent(new Event("pointerleave"));
        vi.advanceTimersByTime(29_000);

        expect(following.value).toBe(false);

        vi.advanceTimersByTime(1_000);

        expect(following.value).toBe(true);
    });
});
