// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import FramedButton from "./FramedButton.vue";

it("lets its words get narrower with the button, so they are cut inside its frame", () => {
    const button = mount(FramedButton, { props: { colors: "" }, slots: { default: "Publish to 65 agents" } });

    expect(button.get("button > span").classes()).toEqual(expect.arrayContaining(["min-w-0", "max-w-full"]));
});
