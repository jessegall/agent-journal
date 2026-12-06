// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import Button from "./Button.vue";

it("gives a solid danger action its background and legible text", () => {
    const button = mount(Button, { props: { variant: "danger-solid" }, slots: { default: "Reset" } });

    expect(button.classes()).toEqual(expect.arrayContaining(["border-danger", "bg-danger", "text-on-danger"]));
});
