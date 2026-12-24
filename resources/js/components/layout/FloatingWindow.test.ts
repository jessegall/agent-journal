// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FloatingWindow from "./FloatingWindow.vue";

describe("FloatingWindow", () => {
    it("names itself by its title, stands where its position says and is kept inside the screen", async () => {
        const shown = mount(FloatingWindow, {
            props: {
                title: "From: Talk",
                resizeLabel: "Resize",
                position: { left: 5000, top: 40, width: 360, height: 260 },
                "onUpdate:position": () => undefined,
            },
            slots: { default: "<p data-body>Card</p>", controls: "<button data-control>Dock back</button>" },
        });

        const placed = shown.emitted("update:position")?.[0]?.[0] as { left: number };

        expect(shown.get("[data-floating-window]").attributes("aria-label")).toBe("From: Talk");
        expect(shown.find("[data-body]").exists()).toBe(true);
        expect(shown.find("[data-control]").exists()).toBe(true);
        expect(placed.left).toBe(window.innerWidth - 360);
    });

    it("moves with the arrows from its title, further with Shift, resizes with Alt, keeps on Enter and undoes on Escape", async () => {
        const position = { left: 100, top: 100, width: 360, height: 260 };
        const shown = mount(FloatingWindow, { props: { title: "From: Talk", resizeLabel: "Resize", position } });
        const title = shown.get("[data-window-title]");
        const latest = (): typeof position => shown.emitted("update:position")!.at(-1)![0] as typeof position;

        await title.trigger("keydown", { key: "ArrowRight" });
        expect(latest().left).toBe(108);

        await shown.setProps({ position: latest() });
        await title.trigger("keydown", { key: "ArrowDown", shiftKey: true });
        expect(latest().top).toBe(132);

        await shown.setProps({ position: latest() });
        await title.trigger("keydown", { key: "ArrowRight", altKey: true });
        expect(latest().width).toBe(368);

        await shown.setProps({ position: latest() });
        await title.trigger("keydown", { key: "Escape" });
        expect(latest()).toEqual(position);

        await shown.setProps({ position: latest() });
        await title.trigger("keydown", { key: "ArrowLeft" });
        await title.trigger("keydown", { key: "Enter" });
        await shown.setProps({ position: latest() });
        await title.trigger("keydown", { key: "Escape" });
        expect(latest().left).toBe(92);
    });

    it("spans the bottom of a narrow screen without a corner to resize", () => {
        const shown = mount(FloatingWindow, {
            props: {
                title: "From: Talk",
                resizeLabel: "Resize",
                position: { left: 0, top: 0, width: 360, height: 260 },
                isAtBottom: true,
            },
        });

        expect(shown.get("[data-floating-window]").classes()).toContain("bottom-0");
        expect(shown.find("[data-window-resize]").exists()).toBe(false);
    });

    it("stands among other windows below the menus of the page, and never smaller than its owner allows", async () => {
        const position = { left: 100, top: 100, width: 100, height: 100 };
        const shown = mount(FloatingWindow, {
            props: { title: "Talk", resizeLabel: "Resize", position, order: 2, smallest: { width: 320, height: 360 } },
        });
        const root = shown.get("[data-floating-window]");

        expect(root.attributes("popover")).toBeUndefined();
        expect((root.element as HTMLElement).style.zIndex).toBe("calc(var(--z-window) + 2)");
        expect(shown.emitted("update:position")?.[0]?.[0]).toMatchObject({ width: 320, height: 360 });

        const alone = mount(FloatingWindow, { props: { title: "Talk", resizeLabel: "Resize", position } });

        expect(alone.get("[data-floating-window]").attributes("popover")).toBe("manual");
    });
});
