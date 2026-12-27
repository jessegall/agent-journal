// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, nextTick, ref } from "vue";
import { TYPING_PAUSE } from "./savedChange";
import { useTypedText } from "./useTypedText";

const saved = ref("Ada");
const onText = vi.fn();

function typedText() {
    const view = mount(
        defineComponent({
            setup: () => useTypedText(() => saved.value, onText),
            template: "<p />",
        }),
    );

    return view.vm;
}

describe("a text that saves itself", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        saved.value = "Ada";
        onText.mockReset();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it("gives the trimmed text once, a moment after the typing stops or as the field is left", () => {
        const text = typedText();

        text.typed = " Grace ";
        text.giveSoon();
        vi.advanceTimersByTime(TYPING_PAUSE - 1);
        expect(onText).not.toHaveBeenCalled();

        text.give();
        vi.advanceTimersByTime(TYPING_PAUSE);
        expect(onText.mock.calls).toEqual([["Grace"]]);
    });

    it("gives nothing for the text that is saved, and takes over one saved elsewhere", async () => {
        const text = typedText();

        text.typed = "Ada ";
        text.give();
        expect(onText).not.toHaveBeenCalled();

        saved.value = "Linus";
        await nextTick();
        expect(text.typed).toBe("Linus");
    });
});
