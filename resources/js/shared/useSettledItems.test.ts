// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick, ref, type ShallowRef } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";
import { useSettledItems } from "./useSettledItems";

const STARTED: ListItemGroupData = { key: "started", label: "Started", position: 0, isFolded: false };
const COMPLETED: ListItemGroupData = { key: "completed", label: "Completed", position: 1, isFolded: true };

beforeEach(() => {
    vi.useFakeTimers();
    vi.stubGlobal("matchMedia", () => ({ matches: false }));
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

function itemIn(group: ListItemGroupData, key: string): PanelItemData {
    return { key, group, label: key } as PanelItemData;
}

function draw(initial: PanelItemData[]) {
    const source = ref(initial);
    let shown!: ShallowRef<PanelItemData[]>;

    mount(
        defineComponent({
            setup() {
                shown = useSettledItems(() => source.value);

                return () => h("div");
            },
        }),
    );

    return { source, shown: () => shown.value };
}

const keysOf = (items: PanelItemData[]): string[] => items.map((item) => item.key);

it("lets a new item join at its place at once while a moved item rests in its old group", async () => {
    const list = draw([itemIn(STARTED, "one"), itemIn(STARTED, "two")]);

    list.source.value = [itemIn(COMPLETED, "one"), itemIn(STARTED, "three"), itemIn(STARTED, "two")];
    await nextTick();

    expect(keysOf(list.shown())).toEqual(["one", "three", "two"]);
    expect(list.shown()[0].group?.key).toBe("started");

    vi.runAllTimers();
    await nextTick();

    expect(keysOf(list.shown())).toEqual(["one", "three", "two"]);
    expect(list.shown()[0].group?.key).toBe("completed");
});

it("puts a new item that comes first at the top while a moved item rests", async () => {
    const list = draw([itemIn(STARTED, "one"), itemIn(STARTED, "two")]);

    list.source.value = [itemIn(STARTED, "zero"), itemIn(COMPLETED, "one"), itemIn(STARTED, "two")];
    await nextTick();

    expect(keysOf(list.shown())).toEqual(["zero", "one", "two"]);
    expect(list.shown()[1].group?.key).toBe("started");
});
