// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import DotBadge from "./DotBadge.vue";

it("shows its word with a dot in its colour", () => {
    const view = mount(DotBadge, { props: { label: "update 48", colour: "green" } });

    expect(view.text()).toBe("update 48");
    expect(view.get("[data-dot]").attributes("data-dot")).toBe("green");
});
