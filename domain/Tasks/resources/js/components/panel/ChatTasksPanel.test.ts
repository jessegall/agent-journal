// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import type { PanelItemData } from "@generated/types/core";

const { default: ChatTasksPanel } = await import("./ChatTasksPanel.vue");

const panel = { emptyNotice: { icon: "todos", title: "None", text: "" }, endedNotice: null } as never;

function draw(items: string[], keys = items) {
    const listed = items.map((key) => ({ key }) as PanelItemData);

    return mount(ChatTasksPanel, {
        props: { panel, items: { items: listed, keys, olderCounts: {} } },
        global: {
            stubs: {
                PanelList: {
                    props: ["items"],
                    template: "<p data-list>{{ items.map((i) => i.key).join() }}</p>",
                },
            },
        },
    });
}

it("shows the tasks the list names, in its order, and none it only still holds", () => {
    const shown = draw(["one", "deleted", "two"], ["two", "one"]);

    expect(shown.get("[data-list]").text()).toBe("two,one");
});
