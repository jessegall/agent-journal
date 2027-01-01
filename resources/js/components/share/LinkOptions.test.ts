// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

enableAutoUnmount(afterEach);

async function mounted(isSecure: boolean) {
    window.isSecureContext = isSecure;
    vi.resetModules();
    const { default: LinkOptions } = await import("./LinkOptions.vue");

    return mount(LinkOptions, { props: { lifetime: "7", withPassword: false } });
}

describe("The options of a public link", () => {
    it("turns the password on and asks for HTTPS on a page without it", async () => {
        const secure = await mounted(true);

        await secure.find("[data-link-password]").trigger("click");

        expect(secure.emitted("update:withPassword")).toEqual([[true]]);
        expect(secure.find("[data-link-password-https]").exists()).toBe(false);

        const plain = await mounted(false);

        expect(plain.find("[data-link-password]").attributes("disabled")).toBeDefined();
        expect(plain.find("[data-link-password-https]").exists()).toBe(true);
    });
});
