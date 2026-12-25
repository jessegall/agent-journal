// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { useAppearance } from "@shared/useAppearance";

const lines = readFileSync("resources/views/first-colors.js", "utf8");

/** Whether the page shows dark. */
function isDark(): boolean {
    return document.documentElement.classList.contains("dark");
}

beforeEach(() => {
    localStorage.clear();
    document.documentElement.classList.remove("dark");
});

describe("the first colours of a page", () => {
    it.each([
        ["dark", false, true],
        ["light", true, false],
        ["system", true, true],
        [null, true, true],
        [null, false, false],
    ])(
        "are those the page itself takes for %s while the system prefers dark is %s",
        (chosen, prefersDark, expected) => {
            vi.stubGlobal("matchMedia", () => ({
                matches: prefersDark,
                addEventListener: () => undefined,
                removeEventListener: () => undefined,
            }));

            if (chosen !== null) localStorage.setItem("appearance", chosen);

            new Function(lines)();
            expect(isDark()).toBe(expected);

            const page = mount(defineComponent({ setup: () => (useAppearance(), () => h("div")) }));

            expect(isDark()).toBe(expected);
            page.unmount();
        },
    );
});
