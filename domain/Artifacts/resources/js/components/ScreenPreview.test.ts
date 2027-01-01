// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { ref } from "vue";

const size = { width: 0, height: 0 };
const motion = ref("no-preference");

vi.mock("@vueuse/core", () => ({
    useElementSize: () => ({ width: ref(size.width), height: ref(size.height) }),
    usePreferredReducedMotion: () => motion,
    useIntersectionObserver: (_: unknown, see: (entries: object[]) => void) => see([{ isIntersecting: true }]),
}));
vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ScreenPreview } = await import("./ScreenPreview.vue");

function preview(width: number, height: number, roomWidth = 200) {
    size.width = roomWidth;
    size.height = 150;
    const screen = {
        title: "Checkout",
        frame: { address: "/artifact-screens/01", title: "Checkout", width, height },
        line: null,
        inProgress: null,
        href: "/artifacts/1",
    };
    const shown = mount(ScreenPreview, { props: { screen } });
    const room = shown.get("[data-screen-room]");
    room.element.getBoundingClientRect = () => ({ left: 10, top: 20, width: 200, height: 150 }) as DOMRect;

    return shown;
}

async function point(shown: ReturnType<typeof preview>, x: number, y: number, pointerType = "mouse") {
    const at = { clientX: 10 + x, clientY: 20 + y, pointerType };

    await shown.get("[data-screen-room]").trigger("pointermove", at);
    await flushPromises();
}

function transform(shown: ReturnType<typeof preview>): string {
    return shown.get<HTMLElement>("[data-screen-picture]").element.style.transform;
}

describe("ScreenPreview", () => {
    afterEach(() => {
        motion.value = "no-preference";
    });

    it("shows no tooltip of the browser over the picture, and names the screen for a screen reader", () => {
        const shown = preview(1000, 750);

        expect(shown.findAll("[title]")).toHaveLength(0);
        expect(shown.get("iframe").attributes("aria-label")).toBe("Checkout");
    });

    it("grows the part under the mouse, follows it and goes back when the mouse leaves", async () => {
        const shown = preview(1000, 750);

        await point(shown, 0, 0);

        expect(transform(shown)).toBe("translate(150px, 0px) scale(2.5)");

        await point(shown, 200, 150);

        expect(transform(shown)).toBe("translate(-150px, -225px) scale(2.5)");

        await shown.get("[data-screen-room]").trigger("pointerleave");

        expect(transform(shown)).toBe("");
    });

    it.each([
        ["keeps the shape of a screen", 1280, 800, "1.6", 240, "240px", "150px"],
        ["shows the top of a very tall page at the width of a phone", 400, 4000, "0.45", 68, "68px", "680px"],
        ["shows the middle of a very wide screen", 1280, 200, "2.2", 330, "960px", "150px"],
    ])("%s", (_, width, height, shape, roomWidth, drawnWidth, drawnHeight) => {
        const shown = preview(width, height, roomWidth);
        const picture = shown.get<HTMLElement>("[data-screen-picture]").element;

        expect(shown.get<HTMLElement>("[data-screen-room]").element.style.aspectRatio).toContain(shape);
        expect([picture.style.width, picture.style.height]).toEqual([drawnWidth, drawnHeight]);
    });

    it("never grows a screen past its own size", async () => {
        const nearly = preview(400, 300);

        await point(nearly, 100, 75);

        expect(transform(nearly)).toContain("scale(2)");

        const small = preview(100, 80);

        await point(small, 100, 75);

        expect(transform(small)).toBe("");
    });

    it("stays as it is under a finger and for a reader who wants less motion", async () => {
        const shown = preview(1000, 750);

        await point(shown, 50, 50, "touch");

        expect(transform(shown)).toBe("");

        motion.value = "reduce";
        await point(shown, 50, 50);

        expect(transform(shown)).toBe("");
    });
});
