// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ScreenRows from "./ScreenRows.vue";

const watched: ((entries: object[]) => void)[] = [];

vi.mock("@vueuse/core", async (original) => ({
    ...(await original<object>()),
    useIntersectionObserver: (_: unknown, see: (entries: object[]) => void) => watched.push(see),
}));
vi.mock("@inertiajs/vue3", () => ({ Link: { props: ["href"], template: "<a :href='href'><slot /></a>" } }));

function row(title: string, first: number, count: number) {
    const screens = Array.from({ length: count }, (_, at) => ({
        title: `S${first + at}`,
        frame: { address: `/artifact-screens/${first + at}`, title: "S", width: 390, height: 844 },
        line: null,
        inProgress: null,
        href: `/artifacts/1/versions/1?screen=${first + at}`,
    }));

    return { title, note: null, screens };
}

describe("ScreenRows", () => {
    it("shows every screen in its rows and loads only the pictures that came into view", async () => {
        const rows = [row("Phone", 1, 30), row("Desktop", 31, 3)];
        const shown = mount(ScreenRows, { props: { rows } });

        expect(shown.findAll("h2").map((heading) => heading.text())).toEqual(["Phone", "Desktop"]);
        expect(shown.findAll("[data-screen-preview]")).toHaveLength(33);
        expect(shown.findAll("iframe")).toHaveLength(0);

        watched.slice(0, 4).forEach((see) => see([{ isIntersecting: true }]));
        watched[4]!([{ isIntersecting: false }]);
        await flushPromises();

        expect(shown.findAll("iframe")).toHaveLength(4);
        expect(shown.get("[data-screen-preview]").attributes("href")).toBe("/artifacts/1/versions/1?screen=1");
        shown.unmount();
    });
});
