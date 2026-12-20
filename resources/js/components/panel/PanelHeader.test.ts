// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PanelHeader from "./PanelHeader.vue";

it("shows its name, then its menu, and asks to close at the far right", async () => {
    const view = mount(PanelHeader, {
        props: { title: "History" },
        slots: { menu: "<button data-menu>More</button>" },
    });

    expect(view.get("h2").text()).toBe("History");
    expect(view.findAll("button").map((button) => button.attributes("aria-label") ?? button.text())).toEqual([
        "More",
        "Close",
    ]);

    await view.get("[data-panel-close]").trigger("click");
    expect(view.emitted("close")).toHaveLength(1);
});

it("gives the place of its name to the tabs of several pages", () => {
    const view = mount(PanelHeader, { props: { title: "History" }, slots: { tabs: "<nav>Tabs</nav>" } });

    expect(view.find("h2").exists()).toBe(false);
    expect(view.get("header").text()).toContain("Tabs");
});
