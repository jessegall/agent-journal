// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h, nextTick, ref, useTemplateRef } from "vue";
import { useChatScroll } from "./useChatScroll";

function chat() {
    const keys = ref(["first"]);
    const pending = ref<string>();
    const own = ref<string>();
    const size = ref(100);
    const offsets = new Map([
        ["sent", 120],
        ["saved", 120],
    ]);
    const Log = defineComponent({
        setup() {
            const log = useTemplateRef<HTMLElement>("log");
            const content = useTemplateRef<HTMLElement>("content");
            const spacer = useTemplateRef<HTMLElement>("spacer");
            useChatScroll(
                log,
                content,
                spacer,
                () => keys.value,
                () => pending.value,
                () => own.value,
            );

            return () =>
                h("div", { ref: "log" }, [
                    h(
                        "div",
                        { ref: "content", "data-height": size.value },
                        (pending.value === undefined ? keys.value : [...keys.value, pending.value]).map((key) =>
                            h("p", {
                                key,
                                "data-scroll-key": key,
                                ref: (element) => {
                                    if (element instanceof HTMLElement) {
                                        Object.defineProperty(element, "offsetTop", {
                                            configurable: true,
                                            get: () => offsets.get(key) ?? 0,
                                        });
                                    }
                                },
                            }),
                        ),
                    ),
                    h("div", { ref: "spacer" }),
                ]);
        },
    });
    const list = mount(Log);
    const element = list.element as HTMLElement;
    const [content, room] = Array.from(element.children) as HTMLElement[];
    Object.defineProperties(element, {
        clientHeight: { get: () => 200 },
        scrollHeight: { get: () => content.offsetHeight + (Number.parseFloat(room.style.height) || 0) },
    });
    Object.defineProperty(content, "offsetHeight", { get: () => Number(content.dataset.height) });

    return { list, element, room, keys, pending, own, size };
}

async function settle(): Promise<void> {
    await nextTick();
    await nextTick();
}

describe("useChatScroll", () => {
    it("lands the pending send once and fills its room before following the bottom", async () => {
        const { list, element, room, keys, pending, own, size } = chat();
        expect(element.scrollTop).toBe(0);

        size.value = 160;
        pending.value = "sent";
        await settle();
        expect(element.scrollTop).toBe(104);
        expect(room.style.height).toBe("144px");
        expect(list.get('[data-scroll-key="sent"]').classes()).toContain("chat-message-land");

        keys.value = ["first", "saved", "reply"];
        own.value = "saved";
        pending.value = undefined;
        size.value = 250;
        await settle();
        expect(element.scrollTop).toBe(104);
        expect(room.style.height).toBe("54px");
        expect(list.get('[data-scroll-key="saved"]').classes()).not.toContain("chat-message-land");

        keys.value = [...keys.value, "more"];
        size.value = 380;
        await settle();
        expect(room.style.height).toBe("0px");
        expect(element.scrollTop).toBe(180);
    });

    it("preserves the reader's place while reading back, then follows again at the end", async () => {
        const { element, keys, size } = chat();
        keys.value = ["first", "second"];
        size.value = 380;
        await settle();

        element.scrollTop = 60;
        element.dispatchEvent(new Event("scroll"));
        keys.value = [...keys.value, "reply"];
        size.value = 460;
        await settle();
        expect(element.scrollTop).toBe(60);

        keys.value = ["older", ...keys.value];
        size.value = 560;
        await settle();
        expect(element.scrollTop).toBe(160);

        element.scrollTop = 360;
        element.dispatchEvent(new Event("scroll"));
        keys.value = [...keys.value, "later"];
        size.value = 640;
        await settle();
        expect(element.scrollTop).toBe(440);
    });
});
