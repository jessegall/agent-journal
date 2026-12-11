// @vitest-environment happy-dom
import { Link } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";

describe("Tab in a strip", () => {
    it("fills its strip, so a click anywhere its hover shows reaches the tab", async () => {
        const view = mount(Tabs, {
            props: { variant: "bare", label: "Open items", modelValue: "one" },
            slots: {
                tabs: () => [
                    h(Tab, { bare: true, strip: true, closable: true, value: "one", label: "One" }),
                    h(Tab, { bare: true, strip: true, closable: true, value: "two", label: "Two" }),
                ],
            },
        });

        const second = view.findAll('[role="tab"]')[1];
        const strip = second.element.parentElement as HTMLElement;

        expect(second.classes()).toEqual(expect.arrayContaining(["flex-1", "self-stretch", "pl-2.5"]));
        expect(strip.className).not.toContain("px-2.5");
        await second.trigger("click");
        expect(view.emitted("update:modelValue")).toEqual([["two"]]);
    });
});

describe("Tab that is a page of its own", () => {
    it("hands its Link the props a visit from another tab of the same record selects", () => {
        const view = mount(Tabs, {
            props: {
                label: "Note",
                modelValue: "logs",
                tabs: [
                    { key: "logs", label: "Logs", href: "/notes/12/logs", only: ["tab", "tabComponent", "logs"] },
                    {
                        key: "proofs",
                        label: "Proofs",
                        href: "/notes/12/proofs",
                        only: ["tab", "tabComponent", "proofs"],
                    },
                ],
            },
        });

        const links = view.findAllComponents(Link);

        expect(links.map((link) => link.props("only"))).toEqual([
            ["tab", "tabComponent", "logs"],
            ["tab", "tabComponent", "proofs"],
        ]);
        expect(links[1].props("prefetch")).toBe(true);
    });
});
