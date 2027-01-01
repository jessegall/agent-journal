// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ScreenStrip from "./ScreenStrip.vue";

function strip(scrollWidth: number) {
    const screens = [{ title: "Checkout", frame: null, line: "Not shown", inProgress: null, href: "/artifacts/1" }];
    const shown = mount(ScreenStrip, { props: { screens }, global: { stubs: { ScreenPreview: true } } });
    const element = shown.get<HTMLElement>("[data-screen-strip]").element;
    const scrollBy = vi.fn();

    Object.defineProperties(element, {
        clientWidth: { value: 400 },
        scrollWidth: { value: scrollWidth },
        scrollLeft: { value: 0, writable: true },
        scrollBy: { value: scrollBy },
    });

    return { shown, element, scrollBy };
}

async function slideTo(at: ReturnType<typeof strip>, left: number): Promise<string[]> {
    at.element.scrollLeft = left;
    await at.shown.get("[data-screen-strip]").trigger("scroll");

    return ["previous", "next"].filter((side) => at.shown.find(`[data-previews-${side}]`).exists());
}

describe("ScreenStrip", () => {
    it("shows an arrow only at an end that has more", async () => {
        const long = strip(1000);

        expect(await slideTo(long, 0)).toEqual(["next"]);
        expect(await slideTo(long, 300)).toEqual(["previous", "next"]);
        expect(await slideTo(long, 600)).toEqual(["previous"]);
        expect(await slideTo(strip(400), 0)).toEqual([]);
    });

    it("slides by an arrow and by the arrow keys", async () => {
        const long = strip(1000);

        await slideTo(long, 300);
        await long.shown.get("[data-previews-next]").trigger("click");
        await long.shown.get("[data-screen-strip]").trigger("keydown", { key: "ArrowLeft" });

        expect(long.scrollBy.mock.calls).toEqual([[{ left: 300 }], [{ left: -300 }]]);
    });
});
