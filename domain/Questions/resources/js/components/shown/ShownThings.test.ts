// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ShownThings from "./ShownThings.vue";

const PICTURE = { name: "Logo", type: "picture" as const, href: "/questions/q/shown/1/0", width: 40, height: 20 };

describe("ShownThings", () => {
    it("is ready once every picture has loaded", async () => {
        const view = mount(ShownThings, { props: { shows: [PICTURE] } });

        expect(view.emitted("ready")?.at(-1)).toEqual([false]);

        await view.get("img").trigger("load");

        expect(view.emitted("ready")?.at(-1)).toEqual([true]);
    });

    it("is never ready while something shown is gone", () => {
        const view = mount(ShownThings, { props: { shows: [{ ...PICTURE, href: null }] } });

        expect(view.find("[data-shown-gone]").exists()).toBe(true);
        expect(view.emitted("ready")?.at(-1)).toEqual([false]);
    });
});
