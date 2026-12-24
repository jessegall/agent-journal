// @vitest-environment happy-dom
import type { Editor } from "@tiptap/core";
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { expect, it, vi } from "vitest";
import SelectionToolbar from "./SelectionToolbar.vue";

function editorWithChosenWords(): Editor {
    return {
        on: vi.fn(),
        off: vi.fn(),
        isActive: () => false,
        isEditable: true,
        isDestroyed: false,
        state: { selection: { from: 1, to: 9, empty: false }, doc: { textBetween: () => "the file" } },
        view: { dom: document.createElement("div"), coordsAtPos: () => ({ top: 90, left: 90 }) },
    } as unknown as Editor;
}

it("puts the cursor in the field of a link when it opens", async () => {
    const editor = editorWithChosenWords();
    const view = mount(SelectionToolbar, { props: { editor }, attachTo: document.body });

    editor.view.dom.dispatchEvent(new KeyboardEvent("keydown", { key: "k", metaKey: true }));
    await nextTick();
    await nextTick();

    expect(document.activeElement).toBe(view.get("input").element);
    view.unmount();
});

it("hands the chosen words to what others offer beside them", async () => {
    const editor = editorWithChosenWords();
    const view = mount(SelectionToolbar, {
        props: { editor },
        slots: { offers: "<template #offers=\"{ words }\"><b>{{ words }}</b></template>" },
    });
    const waitForStill = vi.mocked(editor.on).mock.calls.find(([event]) => event === "selectionUpdate")?.[1];

    vi.useFakeTimers();
    (waitForStill as () => void)();
    vi.runAllTimers();
    vi.useRealTimers();
    await nextTick();

    expect(view.get("b").text()).toBe("the file");
});
