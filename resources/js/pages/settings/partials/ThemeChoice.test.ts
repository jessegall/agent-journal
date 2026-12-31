// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import QuietSelect from "@components/form/QuietSelect.vue";
import { isAppearanceChosen } from "@shared/useAppearance";
import ThemeChoice from "./ThemeChoice.vue";

vi.mock("@inertiajs/vue3", () => ({ router: {}, usePage: () => ({ props: {} }) }));

describe("ThemeChoice", () => {
    beforeEach(() => {
        localStorage.clear();
        document.documentElement.classList.remove("dark");
        window.matchMedia = vi.fn().mockReturnValue({
            matches: false,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        });
    });

    it("shows what this browser keeps, and shows another choice at once", async () => {
        localStorage.setItem("appearance", "light");

        const select = mount(ThemeChoice).findComponent(QuietSelect);

        await select.vm.$nextTick();
        expect(select.props("modelValue")).toBe("light");

        await select.vm.$emit("update:modelValue", "dark");

        expect(isAppearanceChosen("dark")).toBe(true);
        expect(localStorage.getItem("appearance")).toBe("dark");
        expect(document.documentElement.classList.contains("dark")).toBe(true);
    });
});
