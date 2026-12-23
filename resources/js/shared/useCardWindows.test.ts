// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";
import { useCardWindows } from "./useCardWindows";

it("puts a window under the button of its card, also when a notice moved the bar down", () => {
    document.body.innerHTML = '<span data-child-card="agents"></span>';
    const button = document.querySelector("[data-child-card]")!;

    vi.spyOn(button, "getBoundingClientRect").mockReturnValue({ bottom: 70 } as DOMRect);

    const { positionOf, setOpen } = useCardWindows();

    setOpen("agents", true);

    expect(positionOf("agents").top).toBe(78);
});
