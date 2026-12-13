// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { useMediaMatch } from "./useMediaMatch";

describe("useMediaMatch", () => {
    it("says whether the screen matches once mounted, and follows a change", () => {
        let listener: ((event: { matches: boolean }) => void) | null = null;

        vi.stubGlobal("matchMedia", () => ({
            matches: true,
            addEventListener: (_: string, follow: (event: { matches: boolean }) => void) => (listener = follow),
            removeEventListener: () => undefined,
        }));

        let matches = { value: false };
        mount(
            defineComponent({
                setup: () => {
                    matches = useMediaMatch("(max-width: 599px)");
                    return () => h("div");
                },
            }),
        );

        expect(matches.value).toBe(true);

        listener!({ matches: false });

        expect(matches.value).toBe(false);
        vi.unstubAllGlobals();
    });
});
