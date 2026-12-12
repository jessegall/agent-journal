// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import QrCode from "./QrCode.vue";

it("draws the server's code image under its label", () => {
    const code = mount(QrCode, { props: { svg: "<svg data-scan></svg>", label: "Code to scan" } });

    expect(code.find("[data-scan]").exists()).toBe(true);
    expect(code.attributes("aria-label")).toBe("Code to scan");
});
