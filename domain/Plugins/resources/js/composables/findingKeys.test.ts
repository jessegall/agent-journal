// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { useFindingKeys } from "./findingKeys";

const next = vi.fn<() => void>();
const enter = vi.fn<() => void>();

const page = mount(
    defineComponent({
        setup() {
            useFindingKeys(() => ({ j: next, Enter: enter }));

            return () => h("div", [h("input"), h("button")]);
        },
    }),
    { attachTo: document.body },
);

function press(target: string, key: string, options: KeyboardEventInit = {}): void {
    page.find(target).element.dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true, ...options }));
}

describe("the keys that go through the findings", () => {
    afterEach(() => {
        next.mockClear();
        enter.mockClear();
        document.querySelector("[role='dialog']")?.remove();
    });

    it("runs the action of a key, in either case", () => {
        press("button", "j");
        press("button", "J");

        expect(next).toHaveBeenCalledTimes(2);
    });

    it("leaves a key alone that is typed or belongs to the browser", () => {
        press("input", "j");
        press("button", "j", { metaKey: true });

        expect(next).not.toHaveBeenCalled();
    });

    it("leaves Enter to the button that has the focus", () => {
        press("button", "Enter");
        expect(enter).not.toHaveBeenCalled();

        press("div", "Enter");
        expect(enter).toHaveBeenCalledOnce();
    });

    it("waits while a dialog stands over the page", () => {
        const dialog = document.createElement("div");
        dialog.setAttribute("role", "dialog");
        dialog.checkVisibility = () => true;
        document.body.append(dialog);

        press("button", "j");

        expect(next).not.toHaveBeenCalled();
    });
});
