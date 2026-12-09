// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import QrCode from "@components/display/QrCode.vue";

describe("QrCode", () => {
    it("draws the server's SVG in its white box, named for a screen reader", () => {
        const code = mount(QrCode, { props: { svg: "<svg viewBox='0 0 21 21'></svg>", label: "QR code for your app" } });

        const box = code.get("[data-qr-code]");

        expect(box.find("svg").exists()).toBe(true);
        expect([box.attributes("role"), box.attributes("aria-label")]).toEqual(["img", "QR code for your app"]);
        expect(box.classes()).toEqual(expect.arrayContaining(["bg-white", "size-[132px]"]));
    });
});
