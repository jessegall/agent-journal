// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import FieldWithButton from "./FieldWithButton.vue";

it("sends once it is submitted", async () => {
    const field = mount(FieldWithButton, { props: { icon: "link" }, slots: { default: "<input />", end: "Review" } });

    await field.trigger("submit");

    expect(field.emitted("submit")).toHaveLength(1);
    expect(field.text()).toBe("Review");
});
