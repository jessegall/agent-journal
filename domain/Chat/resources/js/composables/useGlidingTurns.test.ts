// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, test, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import { useGlidingTurns } from "./useGlidingTurns";

const TURN_HEIGHT = 40;

const turns = ref<string[]>([]);
const isFollowing = ref(true);
const glides = vi.fn();

beforeEach(() => {
    turns.value = ["question", "thought"];
    isFollowing.value = true;
    glides.mockReset();
    vi.stubGlobal(
        "DOMMatrix",
        class {
            m42 = 0;
        },
    );
    Object.defineProperty(HTMLElement.prototype, "offsetTop", { configurable: true, get: topOf });
    HTMLElement.prototype.animate = function (this: HTMLElement, frames) {
        glides(this.id, frames);

        return {} as Animation;
    };
});

function topOf(this: HTMLElement): number {
    return [...(this.parentElement?.children ?? [])].indexOf(this) * TURN_HEIGHT;
}

async function showChat(): Promise<void> {
    mount(
        defineComponent(() => {
            const list = ref<HTMLElement | null>(null);

            useGlidingTurns(list, () => turns.value.join(), isFollowing);

            return () => h("div", { ref: list }, [h("div", { "data-chat-entries": "" }, turns.value.map(turnOf))]);
        }),
    );
    await nextTick();
    turns.value = [...turns.value, "answer"];
    await nextTick();
    glides.mockReset();
}

function turnOf(turn: string): ReturnType<typeof h> {
    return h("div", { key: turn, id: turn });
}

test("a step above the thought glides what stands below it from where it stood", async () => {
    await showChat();
    turns.value = ["question", "step", "thought", "answer"];
    await nextTick();

    const frames = [{ transform: `translateY(-${TURN_HEIGHT}px)` }, { transform: "none" }];

    expect(glides.mock.calls).toEqual([
        ["thought", frames],
        ["answer", frames],
    ]);
});

test("older turns that load above move nothing", async () => {
    await showChat();
    turns.value = ["older", "question", "thought", "answer"];
    await nextTick();

    expect(glides).not.toHaveBeenCalled();
});

test("nothing glides while the reader stands higher up", async () => {
    await showChat();
    isFollowing.value = false;
    turns.value = ["question", "step", "thought", "answer"];
    await nextTick();

    expect(glides).not.toHaveBeenCalled();
});

test("the look of a turn is asked for only while it moves, and never while the reader stands higher up", async () => {
    const styles = vi.spyOn(globalThis, "getComputedStyle");

    turns.value = Array.from({ length: 100 }, (_, index) => `turn-${index}`);
    await showChat();
    turns.value = [...turns.value, "next"];
    await nextTick();
    isFollowing.value = false;
    turns.value = [...turns.value, "last"];
    await nextTick();

    expect(styles).not.toHaveBeenCalled();
    styles.mockRestore();
});
