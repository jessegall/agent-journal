// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import BoxButton from "./BoxButton.vue";

it("shows its keyword, text and note, with the whole text as its title", () => {
    const view = mount(BoxButton, { props: { keyword: "YIELD", text: "Read the diff.", note: "line 2" } });

    expect(view.text()).toContain("YIELD");
    expect(view.text()).toContain("line 2");
    expect(view.attributes("title")).toBe("YIELD Read the diff.");
    expect(mount(BoxButton, { props: { keyword: "END", round: true } }).classes()).toContain("rounded-full");
});
