// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import FilterMenu from "./FilterMenu.vue";

const ALL = { label: "All", href: "?", isCurrent: true };

function menu(groups: unknown[]) {
    return mount(FilterMenu, {
        props: {
            filters: {
                choices: [
                    { ...ALL, isCurrent: false },
                    { label: "Open", href: "?filter=open", isCurrent: true },
                ],
                groups,
                clearHref: "/tasks?",
                filterLabel: "Filter",
                removeLabel: "Remove filter",
            } as never,
        },
    });
}

it("names every filter that is on, and takes all of them off at once", async () => {
    const visit = vi.spyOn(router, "get").mockImplementation(() => undefined as never);

    const view = menu([
        {
            title: "Who has it",
            choices: [
                { ...ALL, isCurrent: false },
                { label: "Ada", href: "?holder=1", isCurrent: true },
            ],
        },
        { title: "Project", choices: [ALL, { label: "Website", href: "?project=1", isCurrent: false }] },
    ]);

    expect(view.get("[data-chosen-filter]").text()).toBe("Open · Ada");

    await view.get("[data-remove-filter]").trigger("click");

    expect(visit.mock.calls[0]?.[0]).toBe("/tasks?");
});
