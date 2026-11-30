// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { LayoutPartData } from "@/generated/types/core";
import { useLayoutChoosing } from "./layoutChoosing";

// The list's part stands in for a list whose row was chosen: pressing it notifies the split of the row, as a real list does.
vi.mock("@/components/layout/LayoutPart.vue", () => ({
  default: defineComponent({
    props: { part: { type: Object, required: true } },
    setup(props) {
      const choosing = useLayoutChoosing();

      return () =>
        (props.part as LayoutPartData).key === "list"
          ? h("button", { "data-choose": "", onClick: () => (choosing.value = "second") }, "Second")
          : h("p", { "data-reader": "" }, (props.part as LayoutPartData).text ?? "");
    },
  }),
}));

const { default: LayoutBox } = await import("@/components/Box/LayoutBox.vue");

function part(fields: Partial<LayoutPartData> & Pick<LayoutPartData, "tag" | "key" | "style">): LayoutPartData {
  return { size: null, text: null, detail: null, rows: [], children: [], tabs: [], ...fields } as LayoutPartData;
}

function split(reader: string): LayoutPartData {
  return part({
    tag: "box", renderer: "core:components/Box/LayoutBox",
    key: "split",
    style: "split",
    split: { listWidth: 430, narrowShows: "both", readerWidth: "standard" },
    children: [part({ tag: "box", renderer: "core:components/Box/LayoutBox", key: "list", style: "page-list" }), part({ tag: "text", renderer: "core:components/Text/LayoutText", key: "reader", style: "plain", text: reader })],
  });
}

describe("LayoutBox split", () => {
  it("shows the shared skeleton in the reader from the moment a row is chosen until the server answers", async () => {
    const box = mount(LayoutBox, { props: { part: split("First") } });

    await box.get("[data-choose]").trigger("click");
    expect(box.find("[data-layout-reader-loading]").exists()).toBe(true);
    expect(box.find("[data-reader]").exists()).toBe(false);

    await box.setProps({ part: split("Second") });
    expect(box.find("[data-layout-reader-loading]").exists()).toBe(false);
    expect(box.get("[data-reader]").text()).toBe("Second");
  });
});
