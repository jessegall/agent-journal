// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import PanelTitle from "./PanelTitle.vue";

describe("PanelTitle", () => {
    it("shows the title of the panel as its heading", () => {
        const view = mount(PanelTitle, { props: { title: "Versions of this script" } });

        expect(view.find("h3").text()).toBe("Versions of this script");
    });
});
