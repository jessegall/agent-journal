// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import PanZoomArea from "@components/layout/PanZoomArea.vue";
import { translate } from "@shared/translate";

let resize: () => void = () => undefined;
let areaWidth = 600;

beforeEach(() => {
    areaWidth = 600;
    vi.stubGlobal(
        "ResizeObserver",
        class {
            constructor(callback: () => void) {
                resize = callback;
            }
            observe(): void {}
            disconnect(): void {}
        },
    );
    vi.spyOn(HTMLElement.prototype, "clientWidth", "get").mockImplementation(() => areaWidth);
    vi.spyOn(HTMLElement.prototype, "clientHeight", "get").mockReturnValue(400);
});

function area() {
    const view = mount(PanZoomArea, {
        props: { width: 400, height: 200, label: "Flow" },
        slots: { default: "<button data-box>Box</button>" },
    });
    const transform = () => (view.get("[data-pan-zoom-drawing]").element as HTMLElement).style.transform;

    return { view, transform };
}

it("stays centred when its width changes", async () => {
    const { transform } = area();
    await nextTick();
    expect(transform()).toBe("translate(100px, 100px) scale(1)");

    areaWidth = 800;
    resize();
    await nextTick();
    expect(transform()).toBe("translate(200px, 100px) scale(1)");
});

it("moves with a drag, the wheel and the arrow keys, and keeps its middle when the width changes after", async () => {
    const { view, transform } = area();
    await view.trigger("pointerdown", { button: 0, clientX: 10, clientY: 10 });
    await view.trigger("pointermove", { clientX: 30, clientY: 10 });
    await view.trigger("pointerup");
    expect(transform()).toBe("translate(120px, 100px) scale(1)");

    await view.trigger("wheel", { deltaX: 20, deltaY: 50 });
    expect(transform()).toBe("translate(100px, 50px) scale(1)");

    await view.trigger("keydown", { key: "ArrowDown" });
    expect(transform()).toBe("translate(100px, 24px) scale(1)");

    areaWidth = 700;
    resize();
    await nextTick();
    expect(transform()).toBe("translate(150px, 24px) scale(1)");
});

it("stops at the edges of the area, with a grid that moves along", async () => {
    const { view, transform } = area();
    await view.trigger("wheel", { deltaX: -5000, deltaY: -5000 });

    expect(transform()).toBe("translate(176px, 176px) scale(1)");
    expect((view.element as HTMLElement).style.backgroundPosition).toBe("176px 176px");
});

it("zooms with its buttons and fits the drawing again", async () => {
    const { view, transform } = area();
    await view.get('[aria-label="Zoom in"]').trigger("click");
    expect(transform()).toContain("scale(1.2)");

    await view.get(`[aria-label="${translate("core.frontend.layout.pan_zoom_area.fit_it_all")}"]`).trigger("click");
    expect(transform()).toBe("translate(100px, 100px) scale(1)");
});

it("leaves the keys of what stands in the drawing alone", async () => {
    const { view, transform } = area();
    await nextTick();
    const before = transform();
    await view.get("[data-box]").trigger("keydown", { key: "ArrowDown" });

    expect(transform()).toBe(before);
});
