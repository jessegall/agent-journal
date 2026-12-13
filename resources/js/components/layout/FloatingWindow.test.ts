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
});
