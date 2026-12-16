// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { createDragSession } from "./dragSession";

const session = createDragSession<string, "card" | "shelf">({
    zones: { card: "[data-card]", shelf: "[data-shelf]" },
    items: "[data-item]",
    handle: "[data-handle]",
});

const dropped = vi.fn();

const Listener = defineComponent({
    setup() {
        session.onDrop((item, position) => dropped(item, position.zone, position.index));

        return () => h("div");
    },
});

function pointer(type: string, x: number, y: number, values: Partial<PointerEventInit> = {}): PointerEvent {
    return new PointerEvent(type, { clientX: x, clientY: y, button: 0, bubbles: true, cancelable: true, ...values });
}

function press(target: Element, values: Partial<PointerEventInit> = {}): void {
    target.addEventListener("pointerdown", (event) => session.start(event as PointerEvent, "python"), { once: true });
    target.dispatchEvent(pointer("pointerdown", 0, 0, values));
}

describe("createDragSession", () => {
    let view: ReturnType<typeof mount>;

    beforeEach(() => {
        view = mount(Listener);
        document.body.innerHTML = `
            <div data-source><button data-handle></button></div>
            <div data-card><p data-item></p><p data-item></p></div>
            <div data-shelf></div>`;

        document.querySelectorAll<HTMLElement>("[data-item]").forEach((item, index) => {
            item.getBoundingClientRect = () => ({ top: index * 100, height: 100 }) as DOMRect;
        });
    });

    afterEach(() => {
        view.unmount();
        dropped.mockReset();
        window.dispatchEvent(new Event("blur"));
    });

    function over(selector: string): void {
        document.elementFromPoint = () => document.querySelector(selector);
    }

    it("tells where an item is dropped, between the items of the zone", () => {
        over("[data-card]");
        press(document.querySelector("[data-source]")!);
        window.dispatchEvent(pointer("pointermove", 10, 120));

        expect(session.drag.value?.over?.index).toBe(1);

        window.dispatchEvent(pointer("pointerup", 10, 120));

        expect(dropped).toHaveBeenCalledWith("python", "card", 1);
        expect(session.drag.value).toBeNull();
    });

    it("drops after the last item, and on another zone", () => {
        over("[data-card]");
        press(document.querySelector("[data-source]")!);
        window.dispatchEvent(pointer("pointermove", 10, 190));
        window.dispatchEvent(pointer("pointerup", 10, 190));
        over("[data-shelf]");
        press(document.querySelector("[data-source]")!);
        window.dispatchEvent(pointer("pointermove", 10, 190));
        window.dispatchEvent(pointer("pointerup", 10, 190));

        expect(dropped.mock.calls).toEqual([
            ["python", "card", 2],
            ["python", "shelf", 0],
        ]);
    });

    it("is no drag while the pointer hardly moves, and ends without a drop on Escape or outside a zone", () => {
        over("[data-card]");
        press(document.querySelector("[data-source]")!);
        window.dispatchEvent(pointer("pointermove", 2, 2));
        window.dispatchEvent(pointer("pointerup", 2, 2));

        press(document.querySelector("[data-source]")!);
        window.dispatchEvent(pointer("pointermove", 10, 10));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        window.dispatchEvent(pointer("pointerup", 10, 10));

        over("[data-source]");
        press(document.querySelector("[data-source]")!);
        window.dispatchEvent(pointer("pointermove", 10, 10));
        window.dispatchEvent(pointer("pointerup", 10, 10));

        expect(dropped).not.toHaveBeenCalled();
    });

    it("starts by touch only on the handle", () => {
        over("[data-card]");
        press(document.querySelector("[data-source]")!, { pointerType: "touch" });
        window.dispatchEvent(pointer("pointermove", 10, 10));

        expect(session.drag.value).toBeNull();

        press(document.querySelector("[data-handle]")!, { pointerType: "touch" });
        window.dispatchEvent(pointer("pointermove", 10, 10));

        expect(session.drag.value?.item).toBe("python");
    });
});
