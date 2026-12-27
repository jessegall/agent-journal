// @vitest-environment happy-dom
import { Link } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";

describe("Tab as a pill", () => {
    it("marks the chosen one, and hides the close button of the others until it is pointed at", async () => {
        const view = mount(Tabs, {
            props: { variant: "bare", label: "Open items", modelValue: "one" },
            slots: {
                tabs: () => [
                    h(Tab, { bare: true, pill: true, closable: true, value: "one", label: "One" }),
                    h(Tab, { bare: true, pill: true, closable: true, value: "two", label: "Two" }),
                ],
            },
        });

        const [first, second] = view.findAll('[role="tab"]');

        expect([first, second].map((tab) => tab.attributes("aria-selected"))).toEqual(["true", "false"]);
        expect(view.findAll("button")[1].element.parentElement?.className).toContain("opacity-0");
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
