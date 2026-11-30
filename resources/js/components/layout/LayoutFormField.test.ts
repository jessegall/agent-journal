// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { LayoutField } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
  useForm: (values: Record<string, unknown>) => ({ ...values, errors: {} }),
  usePage: () => ({ url: "/", props: {} }),
  router: { on: () => () => undefined },
}));

const { default: LayoutFormField } = await import("./LayoutFormField.vue");

function choicePart(): LayoutField {
  return {
    renderer: "core:components/Field/LayoutField",
    key: "model",
    style: "choice",
    text: "Model for new starts",
    detail: null,
    field: { name: "model", value: "", options: ["", "opus"], optionLabels: ["The driver's own", "opus"] },
  } as unknown as LayoutField;
}

describe("a choice in a settings row", () => {
  it("marks its label as the field's label, which the row keeps for screen readers only", () => {
    const part = choicePart();
    const field = mount(LayoutFormField, {
      props: { part, field: part.field, form: { model: "", errors: {} } as never },
    });
    const label = field.get("[data-field-label]");

    expect(label.text()).toBe("Model for new starts");
    expect(field.get("button").attributes("aria-labelledby")).toBe(label.attributes("id"));
  });
});
