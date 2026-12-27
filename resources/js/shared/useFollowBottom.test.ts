// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref, shallowRef } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";

const messages = ref(["first"]);
const followsWhenAway = ref(true);
let mounted: ReturnType<typeof mount> | undefined;
let following: ReturnType<typeof useFollowBottom>["isFollowing"];
let followAgain: ReturnType<typeof useFollowBottom>["followAgain"];
let standAt: ReturnType<typeof useFollowBottom>["standAt"];

const List = defineComponent({
    setup() {
        const list = shallowRef<HTMLElement | null>(null);
        ({
            isFollowing: following,
            followAgain,
            standAt,
        } = useFollowBottom(list, () => messages.value.length, { followsWhenAway: followsWhenAway.value }));

        return () => h("div", { ref: list, "data-list": "" }, messages.value.join(" "));
    },
});

function scrollList(element: HTMLElement, top: number): void {
    Object.defineProperty(element, "scrollHeight", { value: 1000, configurable: true });
    Object.defineProperty(element, "clientHeight", { value: 200, configurable: true });
    Object.defineProperty(element, "scrollTop", { value: top, configurable: true });
    element.dispatchEvent(new Event("scroll"));
}

async function mountList(): Promise<ReturnType<typeof mount>> {
    const view = mount(List, { attachTo: document.body });

    mounted = view;

    await nextTick();
    await nextTick();

    return view;
}

beforeEach(() => {
    vi.spyOn(HTMLElement.prototype, "scrollTo").mockImplementation(() => undefined);
});

afterEach(() => {
    mounted?.unmount();
    vi.restoreAllMocks();
    vi.useRealTimers();
    messages.value = ["first"];
    followsWhenAway.value = true;
});

describe("useFollowBottom", () => {
    it("shows the bottom of the list as soon as it shows", async () => {
        await mountList();

        expect(HTMLElement.prototype.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ behavior: "instant" }));
    });

    it("scrolls to the bottom when new content arrives while following", async () => {
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;
        element.scrollTo = vi.fn();

        messages.value = [...messages.value, "second"];
        await nextTick();
        await nextTick();

        expect(element.scrollTo).toHaveBeenCalled();
    });

    it("follows again and shows the bottom when asked, also while scrolled up", async () => {
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;
        element.scrollTo = vi.fn();

        scrollList(element, 800);
        scrollList(element, 300);
        await followAgain();

        expect(following.value).toBe(true);
        expect(element.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ top: 1000 }));
    });

    it("stops following when the reader scrolls up, and follows again at the bottom", async () => {
        const view = await mountList();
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

    it("lets go at the smallest turn up, before the list moved, until the reader turns down", async () => {
        const view = await mountList();
        const element = view.element as HTMLElement;

        scrollList(element, 800);
        element.dispatchEvent(new WheelEvent("wheel", { deltaY: -4 }));

        expect(following.value).toBe(false);

        scrollList(element, 796);
        scrollList(element, 798);

        expect(following.value).toBe(false);

        element.dispatchEvent(new WheelEvent("wheel", { deltaY: 4 }));

        expect(following.value).toBe(true);
    });

    it("keeps following when the wheel turns a part inside the list that scrolls by itself", async () => {
        const view = await mountList();
        const element = view.element as HTMLElement;
        const output = document.createElement("pre");

        output.style.overflowY = "auto";
        element.append(output);
        scrollList(element, 800);
        Object.defineProperty(output, "scrollHeight", { value: 500 });
        Object.defineProperty(output, "clientHeight", { value: 100 });
        output.scrollTop = 50;
        output.dispatchEvent(new WheelEvent("wheel", { deltaY: -4, bubbles: true }));

        expect(following.value).toBe(true);
    });

    it("does not glide on from a place above the bottom it was put at, such as a message a link names", async () => {
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;
        scrollList(element, 300);
        element.scrollTo = vi.fn();

        standAt(300);
        messages.value = [...messages.value, "second"];
        await nextTick();
        await nextTick();

        expect(following.value).toBe(false);
        expect(element.scrollTo).toHaveBeenCalledOnce();
        expect(element.scrollTo).toHaveBeenCalledWith({ top: 300, behavior: "instant" });
    });

    it("jumps to what comes in right after it was put at its bottom, and glides to what comes later", async () => {
        vi.useFakeTimers({ toFake: ["Date"] });
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;
        const scrollTo = vi.fn();
        scrollList(element, 800);
        element.scrollTo = scrollTo;

        standAt(1000);
        messages.value = [...messages.value, "second"];
        await nextTick();
        await nextTick();

        expect(scrollTo).toHaveBeenLastCalledWith({ top: 1000, behavior: "instant" });

        vi.setSystemTime(Date.now() + 5000);
        messages.value = [...messages.value, "third"];
        await nextTick();
        await nextTick();

        expect(scrollTo).toHaveBeenLastCalledWith({ top: 1000, behavior: "smooth" });
    });

    it("keeps following while it glides down to new content", async () => {
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;

        scrollList(element, 600);
        scrollList(element, 700);

        expect(following.value).toBe(true);
    });

    it("follows again after the pointer stays outside the list for thirty seconds", async () => {
        vi.useFakeTimers();
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;

        scrollList(element, 800);
        scrollList(element, 300);
        element.dispatchEvent(new Event("pointerleave"));
        vi.advanceTimersByTime(29_000);

        expect(following.value).toBe(false);

        vi.advanceTimersByTime(1_000);

        expect(following.value).toBe(true);
    });

    it("stays where the reader is, however long the pointer is elsewhere, when told so", async () => {
        vi.useFakeTimers();
        followsWhenAway.value = false;
        const view = await mountList();
        const element = view.find("[data-list]").element as HTMLElement;

        scrollList(element, 800);
        scrollList(element, 300);
        element.dispatchEvent(new Event("pointerleave"));
        vi.advanceTimersByTime(60_000);

        expect(following.value).toBe(false);
    });
});
