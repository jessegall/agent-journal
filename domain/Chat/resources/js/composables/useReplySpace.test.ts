// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import { useReplySpace } from "./useReplySpace";

const LIST_HEIGHT = 500;

type Turn = { height: number; isMessage: boolean; gap?: number };

beforeEach(() => {
    vi.stubGlobal(
        "ResizeObserver",
        class {
            observe(): void {}
            disconnect(): void {}
        },
    );
    vi.stubGlobal(
        "DOMMatrix",
        class {
            m42 = 0;
        },
    );
});

/** What stays above the last turn once the list stands at its bottom. */
async function heightAboveLast(turns: Turn[]): Promise<number> {
    const content = ref(0);
    const tops = new Map<Element, { top: number; height: number }>();

    const view = mount(
        defineComponent({
            setup() {
                const list = ref<HTMLElement | null>(null);
                const space = ref<HTMLElement | null>(null);

                useReplySpace(
                    list,
                    space,
                    () => list.value?.querySelector("[data-last]") ?? null,
                    () => content.value,
                );

                return () =>
                    h("div", { ref: list }, [
                        h(
                            "div",
                            turns.map((turn, index) =>
                                h(
                                    "div",
                                    { "data-turn": "", "data-last": index === turns.length - 1 ? "" : undefined },
                                    [turn.isMessage ? h("p", { id: `message-${index}` }) : h("p")],
                                ),
                            ),
                        ),
                        h("div", { ref: space, "data-space": "" }),
                    ]);
            },
        }),
    );

    let top = 0;
    const elements = view.findAll("[data-turn]").map((turn) => turn.element);

    turns.forEach((turn, index) => {
        top += turn.gap ?? 24;
        tops.set(elements[index], { top, height: turn.height });
        top += turn.height;
    });

    const space = view.get<HTMLElement>("[data-space]").element;
    tops.set(space, { top, height: 0 });

    Object.defineProperty(view.element, "clientHeight", { value: LIST_HEIGHT });
    vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
        return { top: 0, height: 0, ...tops.get(this) } as DOMRect;
    });

    content.value++;
    await view.vm.$nextTick();

    const written = turns[turns.length - 1].height;

    return LIST_HEIGHT - Number.parseFloat(space.style.height) - written;
}

it("keeps what came since the message before it above the sent message, whole and with a gap", async () => {
    const above = await heightAboveLast([
        { height: 300, isMessage: true },
        { height: 40, isMessage: true },
        { height: 20, isMessage: false },
        { height: 60, isMessage: true },
    ]);

    expect(above).toBe(22 + 40 + 24 + 20 + 24);
});

it("leaves out a turn that does not fit whole, and shows nothing of it", async () => {
    const above = await heightAboveLast([
        { height: 900, isMessage: true },
        { height: 20, isMessage: false, gap: 8 },
        { height: 60, isMessage: true },
    ]);

    expect(above).toBe(8 + 20 + 24);
});

it("brings the sent message itself to the top after a long one", async () => {
    const above = await heightAboveLast([
        { height: 900, isMessage: true },
        { height: 60, isMessage: true },
    ]);

    expect(above).toBe(22);
});
