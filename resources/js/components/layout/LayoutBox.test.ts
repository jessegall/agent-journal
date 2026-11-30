// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { ComponentNode } from "@/generated/types/component-nodes";
import type { LayoutBox as LayoutBoxNode } from "@/generated/types/core";
import { useLayoutChoosing } from "./layoutChoosing";

// The list's part stands in for a list whose row was chosen: pressing it notifies the split of the row, as a real list does.
vi.mock("@/components/ComponentView/ComponentView.vue", () => ({
  default: defineComponent({
    props: { node: { type: Object, required: true } },
    setup(props) {
      const choosing = useLayoutChoosing();
      const node = props.node as { key: string; text?: string | null };

      return () =>
        node.key === "list"
          ? h("button", { "data-choose": "", onClick: () => (choosing.value = "second") }, "Second")
          : h("p", { "data-reader": "" }, node.text ?? "");
    },
  }),
}));

const { default: LayoutBox } = await import("@/components/Box/LayoutBox.vue");

function split(reader: string): LayoutBoxNode {
  const list = { renderer: "core:components/Box/LayoutBox", key: "list", style: "page-list", children: [] };
  const shown = { renderer: "core:components/Text/LayoutText", key: "reader", style: "plain", text: reader, detail: null };

  return {
    renderer: "core:components/Box/LayoutBox",
    key: "split",
    style: "split",
    split: { listWidth: 430, narrowShows: "both", readerWidth: "standard" },
    children: [list, shown] as ComponentNode[],
  };
}

describe("LayoutBox split", () => {
  it("shows the shared skeleton in the reader from the moment a row is chosen until the server answers", async () => {
    const box = mount(LayoutBox, { props: { node: split("First") } });

    await box.get("[data-choose]").trigger("click");
    expect(box.find("[data-layout-reader-loading]").exists()).toBe(true);
    expect(box.find("[data-reader]").exists()).toBe(false);

    await box.setProps({ node: split("Second") });
    expect(box.find("[data-layout-reader-loading]").exists()).toBe(false);
    expect(box.get("[data-reader]").text()).toBe("Second");
  });
});
