// @vitest-environment happy-dom
import { Link } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";

describe("Tab as a pill", () => {
    it("is 28 px high, the chosen one has a background and the others show their close button on hover", async () => {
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

        expect(first.element.parentElement?.className).toContain("bg-sel");
        expect(second.element.parentElement?.className).not.toContain("bg-sel");
        expect(second.element.parentElement?.className).toContain("h-7");
        expect(view.findAll("button")[1].element.parentElement?.className).toContain("opacity-0");
        await second.trigger("click");
        expect(view.emitted("update:modelValue")).toEqual([["two"]]);
    });

    it("is drawn as a heading without a background when it stands alone", () => {
        const view = mount(Tabs, {
            props: { variant: "bare", label: "Open items", modelValue: "one" },
            slots: { tabs: () => [h(Tab, { bare: true, pill: true, alone: true, value: "one", label: "One" })] },
        });

        const tab = view.find('[role="tab"]');

        expect(tab.element.parentElement?.className).not.toContain("bg-sel");
        expect(tab.classes()).toContain("font-semibold");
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
