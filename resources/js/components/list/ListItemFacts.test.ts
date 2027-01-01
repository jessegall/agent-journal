// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import type { ListFactsData } from "@/generated/types/core";
import ListItemFacts from "./ListItemFacts.vue";

function facts(given: Partial<ListFactsData> = {}): ListFactsData {
    return {
        priority: {
            title: "Priority",
            mark: "priority",
            label: "Low",
            level: 10,
            menu: { mark: "tasks.priority/one" },
        },
        assignee: "Etta Corbett",
        assigneeLabel: "Etta Corbett",
        badges: [],
        words: null,
        ...given,
    };
}

function draw(given: Partial<ListFactsData> = {}) {
    return mount(ListItemFacts, { props: { facts: facts(given), showsPriority: true, showsDetails: true } });
}

it("says the priority and who has it, with their initials", () => {
    const view = draw();

    expect(view.text()).toContain("Priority: Low");
    expect(view.text()).toContain("Etta Corbett");
    expect(view.text()).toContain("EC");
    expect(view.find("[data-dot-badge]").exists()).toBe(false);
});

it("draws an empty circle for nobody", () => {
    const view = draw({ assignee: null, assigneeLabel: "Unassigned" });

    expect(view.find("[data-avatar-empty]").exists()).toBe(true);
    expect(view.text()).toContain("Unassigned");
});

it("shows the first badge and how many more, naming them all", () => {
    const view = draw({
        badges: [
            { label: "update 47", colour: "teal" },
            { label: "update 48", colour: "green" },
            { label: "design", colour: "pink" },
        ],
    });

    expect(view.findAll("[data-dot-badge]")).toHaveLength(1);
    expect(view.get("[data-list-facts-more]").text()).toBe("+2");
    expect(view.text()).toContain("update 47, update 48, design");
});

it("draws the priority's mark where no button stands over it", () => {
    const view = mount(ListItemFacts, {
        props: { facts: facts(), showsPriority: true, showsDetails: true, drawsPriority: true },
    });

    expect(view.find("[data-level-mark]").exists()).toBe(true);
    expect(draw().find("[data-level-mark]").exists()).toBe(false);
});
