// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { defineComponent, nextTick, ref } from "vue";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { post } }));

const { useCodeTheme } = await import("./codeTheme");

function host(theme: () => string) {
    return mount(
        defineComponent({
            setup() {
                useCodeTheme(theme);

                return () => null;
            },
        }),
    );
}

const root = () => document.documentElement.style;

describe("useCodeTheme", () => {
    afterEach(() => {
        localStorage.clear();
        post.mockClear();
        root().cssText = "";
    });

    it("sets the theme once on the root of the page and follows a change", async () => {
        const theme = ref("darcula");
        const view = host(() => theme.value);

        expect(root().getPropertyValue("--scheme-code-bg")).toBe("#2b2b2b");

        theme.value = "islands-light";
        await nextTick();

        expect(root().getPropertyValue("--scheme-code-bg")).toBe("#ffffff");

        theme.value = "journal";
        await nextTick();

        expect(root().getPropertyValue("--scheme-code-bg")).toBe("");
        view.unmount();
    });

    it("saves a theme chosen in this browser before, once", () => {
        localStorage.setItem("script-color-scheme", "darcula");

        host(() => "islands-dark").unmount();

        expect(post).toHaveBeenCalledWith(expect.any(String), { value: "darcula" }, expect.anything());
        expect(localStorage.getItem("script-color-scheme")).toBeNull();
    });

    it("leaves a theme chosen as a setting alone", () => {
        localStorage.setItem("script-color-scheme", "darcula");

        host(() => "islands-light").unmount();

        expect(post).not.toHaveBeenCalled();
        expect(localStorage.getItem("script-color-scheme")).toBeNull();
    });
});
