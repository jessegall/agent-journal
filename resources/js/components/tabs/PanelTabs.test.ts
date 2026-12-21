// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PanelTabs } = await import("./PanelTabs.vue");

it("moves along the tabs with the arrow keys, round from the last to the first", async () => {
    const tabs = [
        { key: "first", label: "First", icon: "activity" as const, href: "/first" },
        { key: "second", label: "Second", icon: "file" as const, href: "/second" },
    ];
    const view = mount(PanelTabs, { props: { tabs, openKey: "first", label: "Panels" }, attachTo: document.body });
    const [first, second] = view.findAll<HTMLElement>("[role=tab]");

    first.element.focus();
    await first.trigger("keydown", { key: "ArrowRight" });
    expect(document.activeElement).toBe(second.element);

    await second.trigger("keydown", { key: "ArrowRight" });
    expect(document.activeElement).toBe(first.element);
});
