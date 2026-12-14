// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import CaptionBar from "./CaptionBar.vue";

it("stands along the top with its caption and actions", () => {
    const view = mount(CaptionBar, {
        props: { caption: "PHP", edge: "top" },
        slots: { default: "<button>Copy</button>" },
    });

    expect(view.get("header [data-caption]").text()).toBe("PHP");
    expect(view.get("header button").text()).toBe("Copy");
});

it("stands along the bottom with its border on top", () => {
    const view = mount(CaptionBar, { props: { caption: "Ran 3 cases", edge: "bottom" } });

    expect(view.get("[data-caption]").text()).toBe("Ran 3 cases");
    expect(view.get("[data-caption-bar]").classes()).toContain("border-t");
});
