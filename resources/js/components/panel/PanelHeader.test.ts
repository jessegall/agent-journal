// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PanelHeader } = await import("./PanelHeader.vue");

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

it("leads back to the list only while it is given the way", async () => {
    const view = mount(PanelHeader, { props: { title: "Page 7" } });

    expect(view.find("[data-panel-back]").exists()).toBe(false);

    await view.setProps({ backHref: "/pages/1/items", backLabel: "Back to list" });

    expect(view.get("[data-panel-back]").attributes("href")).toBe("/pages/1/items");
    expect(view.get("[data-panel-back]").attributes("aria-label")).toBe("Back to list");
});
