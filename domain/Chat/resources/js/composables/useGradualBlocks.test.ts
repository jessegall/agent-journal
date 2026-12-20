// @vitest-environment happy-dom
import { effectScope, ref } from "vue";
import { afterEach, beforeEach, expect, test, vi } from "vitest";
import { useGradualBlocks } from "./useGradualBlocks";

beforeEach(() => void vi.useFakeTimers());
afterEach(() => void vi.useRealTimers());

test("many blocks that arrive together show a few at a time, and those there at the start at once", () => {
    const blocks = ref(["a", "b", "c"]);
    const shown = effectScope().run(() => useGradualBlocks(() => blocks.value))!;

    expect(shown.value).toEqual(["a", "b", "c"]);

    blocks.value = ["a", "b", "c", "d", "e", "f", "g", "h"];

    expect(shown.value).toHaveLength(5);

    vi.runAllTimers();

    expect(shown.value).toEqual(blocks.value);

    blocks.value = [];

    expect(shown.value).toEqual([]);
});
