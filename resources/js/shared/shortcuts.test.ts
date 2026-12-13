// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, ref } from "vue";
import { describe, expect, it } from "vitest";
import { listedShortcuts, useShortcuts } from "@shared/shortcuts";

const jump = { keys: ["G"], does: "Go to the top" };

function page(isOn = ref(true)) {
    return mount(
        defineComponent({
            setup() {
                useShortcuts("Menus and lists", [jump], isOn);

                return () => h("div");
            },
        }),
    );
}

describe("shortcuts", () => {
    it("lists a shortcut while the part that handles it is mounted, and not after it is gone", () => {
        expect(listedShortcuts()).not.toContainEqual(jump);

        const view = page();

        expect(listedShortcuts()).toContainEqual(jump);

        view.unmount();

        expect(listedShortcuts()).not.toContainEqual(jump);
    });

    it("lists a shortcut once however many parts declare it, and only while it is on", async () => {
        const isOn = ref(true);
        const first = page(isOn);
        const second = page();

        expect(listedShortcuts().filter((shortcut) => shortcut.does === jump.does)).toHaveLength(1);

        isOn.value = false;
        await first.vm.$nextTick();
        first.unmount();
        second.unmount();

        expect(listedShortcuts()).not.toContainEqual(jump);
    });

    it("lists the shortcuts of Anywhere before the others", () => {
        const view = page();
        const anywhere = mount(
            defineComponent({
                setup() {
                    useShortcuts("Anywhere", [{ keys: ["Esc"], does: "Close" }]);

                    return () => h("div");
                },
            }),
        );

        expect(listedShortcuts().map((shortcut) => shortcut.does)).toEqual(["Close", "Go to the top"]);

        view.unmount();
        anywhere.unmount();
    });
});
