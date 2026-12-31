// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { computed } from "vue";
import { expect, it, vi } from "vitest";
import { panelCloseHrefKey } from "./panelCloseHref";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: PagePanel } = await import("./PagePanel.vue");

it("closes the panel by leading where the page says", () => {
    const closeHref = computed(() => "/books/b1/pages/p1");
    const panel = mount(PagePanel, {
        props: { icon: "document", title: "History" },
        global: { provide: { [panelCloseHrefKey as symbol]: closeHref } },
    });

    expect(panel.get("a").attributes("href")).toBe("/books/b1/pages/p1");
});
