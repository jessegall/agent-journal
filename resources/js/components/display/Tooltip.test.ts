// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { h } from "vue";
import Tooltip from "@components/display/Tooltip.vue";

function mountTooltip(side: "above" | "right" = "above") {
    return mount(Tooltip, {
        props: { text: "History", side, delay: 10 },
        slots: { default: () => h("button", { type: "button" }, "H") },
        attachTo: document.body,
    });
}

describe("the tooltip", () => {
    afterEach(() => {
        vi.useRealTimers();
        document.body.innerHTML = "";
    });

    it("opens on the page's top layer above its trigger, outside any container that clips it", async () => {
        vi.useFakeTimers();
        const view = mountTooltip();

        await view.trigger("mousemove", { movementX: 4 });
        await vi.advanceTimersByTimeAsync(20);

        const tip = document.body.querySelector<HTMLElement>(":scope > [role=tooltip]");
        expect(tip?.textContent).toBe("History");
        expect(view.element.querySelector("[role=tooltip]")).toBeNull();
    });

    it("stays closed when its trigger comes to stand under a pointer that lies still", async () => {
        vi.useFakeTimers();
        const view = mountTooltip();

        await view.trigger("mousemove", { movementX: 0, movementY: 0 });
        await vi.advanceTimersByTimeAsync(20);

        expect(document.body.querySelector("[role=tooltip]")).toBeNull();
    });

    it("shows a shortcut behind its label", async () => {
        vi.useFakeTimers();
        const view = mountTooltip();
        await view.setProps({ shortcut: "Ctrl K" });

        await view.trigger("mousemove", { movementX: 4 });
        await vi.advanceTimersByTimeAsync(20);

        const shortcut = document.body.querySelector<HTMLElement>("[role=tooltip] [data-shortcut]");
        expect(shortcut?.textContent).toBe("Ctrl K");
    });

    it("opens below a trigger at the top of the window, where no room is left above it", async () => {
        vi.useFakeTimers();
        const view = mountTooltip();
        view.element.getBoundingClientRect = () => new DOMRect(100, 4, 24, 24);

        await view.trigger("mousemove", { movementX: 4 });
        await vi.advanceTimersByTimeAsync(20);

        const tip = document.body.querySelector<HTMLElement>("[role=tooltip]");
        expect([tip?.style.top, tip?.style.transform]).toEqual(["34px", "translateX(-50%)"]);
    });

    it("sits beside its trigger on the right when asked, and hides on leaving", async () => {
        vi.useFakeTimers();
        const view = mountTooltip("right");

        await view.trigger("mousemove", { movementX: 4 });
        await vi.advanceTimersByTimeAsync(20);
        expect(document.body.querySelector<HTMLElement>("[role=tooltip]")?.style.transform).toBe("translateY(-50%)");

        await view.trigger("mouseleave");
        expect(document.body.querySelector("[role=tooltip]")).toBeNull();
    });

    it("moves back inside the window when it would reach past the right edge", async () => {
        vi.useFakeTimers();
        const prototype = HTMLElement.prototype;
        const measured = vi.spyOn(prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
            return this.getAttribute("role") === "tooltip"
                ? new DOMRect(window.innerWidth - 20, 40, 60, 20)
                : new DOMRect(window.innerWidth - 24, 80, 24, 24);
        });
        mountTooltip();

        await document.body.querySelector("span")?.dispatchEvent(new MouseEvent("mousemove", { movementX: 4 }));
        await vi.advanceTimersByTimeAsync(20);

        expect(document.body.querySelector<HTMLElement>("[role=tooltip]")?.style.marginLeft).toBe("-46px");
        measured.mockRestore();
    });
});
