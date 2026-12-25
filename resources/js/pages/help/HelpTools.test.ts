// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import { provideReadingPage, type ReadingPage } from "@/composables/readingPage";
import type { HelpToolGroupData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: HelpTools } = await import("./HelpTools.vue");

const GROUPS: HelpToolGroupData[] = [
    {
        key: "processes",
        title: "Processes",
        href: "/help/tools#processes",
        tools: [
            { name: "processes_start", description: "Starts a command.", href: "/help/tools/processes_start" },
            { name: "processes_stop", description: "Stops a process.", href: "/help/tools/processes_stop" },
        ],
    },
    {
        key: "tasks",
        title: "Tasks",
        href: "/help/tools#tasks",
        tools: [{ name: "tasks_create", description: "Creates an open task.", href: "/help/tools/tasks_create" }],
    },
];

let view: VueWrapper;
let page: ReadingPage;

beforeEach(() => {
    page = {
        counts: ref(null),
        gonePath: ref(null),
        writtenTitle: ref(null),
        hasWindowBeside: ref(false),
        searchAll: vi.fn(),
        openSearch: vi.fn(),
        editContents: vi.fn(),
    };
    view = mount(
        defineComponent({
            setup() {
                provideReadingPage(page);

                return () => h(HelpTools, { toolGroups: GROUPS });
            },
        }),
    );
});

afterEach(() => view.unmount());

function names(): string[] {
    return view.findAll("[data-tool-line] .font-mono").map((name) => name.text());
}

it("lists every tool under its group", () => {
    expect(names()).toEqual(["processes_start", "processes_stop", "tasks_create"]);
    expect(view.findAll("h2").map((heading) => heading.text())).toEqual(["Processes 2", "Tasks 1"]);
    expect(page.counts.value).toBeNull();
});

it("keeps the tools with a word that starts with what is typed, marks it and counts them in the contents", async () => {
    await view.get("input").setValue("sta");

    expect(names()).toEqual(["processes_start"]);
    expect(view.findAll("[data-highlight]").map((mark) => mark.text())).toEqual(["sta", "Sta"]);
    expect(page.counts.value).toEqual({ "/help/tools#processes": 1 });
});

it("says that no tool holds the words, and searches all help for them", async () => {
    await view.get("input").setValue("cess");

    const state = view.get("[data-reading-state]");

    expect(state.text()).toContain("“cess”");
    await state.findAll("button")[1].trigger("click");
    expect(page.searchAll).toHaveBeenCalledWith("cess");

    await state.findAll("button")[0].trigger("click");
    expect(names()).toHaveLength(3);
    expect(page.counts.value).toBeNull();
});
