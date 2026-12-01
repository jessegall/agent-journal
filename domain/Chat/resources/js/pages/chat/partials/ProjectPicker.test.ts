// @vitest-environment happy-dom
import { projectsPage } from "@library/sessionStarts";
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import type { ProjectLocationData } from "@library/CoreTypes";

function row(sourceId: string, label: string, extra: Partial<ProjectLocationData> = {}): ProjectLocationData {
    return {
        sourceType: "binding",
        sourceId,
        label,
        environment: "Main",
        machine: "Owner laptop",
        isReady: true,
        hasWorktree: true,
        modes: ["direct", "worktree"],
        refusal: null,
        worktreeRefusal: null,
        containerRefusal: null,
        ...extra,
    } as unknown as ProjectLocationData;
}

// The start places as the reader holds them; a test sets what it has read and whether a read runs.
const reader = await vi.hoisted(async () => {
    const { ref: makeRef, shallowRef } = await import("vue");

    return {
        locations: shallowRef<ProjectLocationData[]>([]),
        nextCursor: makeRef<string | null>(null),
        isLoading: makeRef(false),
        search: makeRef(""),
        scratchFolderDescription: makeRef("The agent keeps an empty folder of its own for its files."),
        searches: [] as string[],
        pagesAsked: 0,
    };
});

vi.mock("@library/useStartLocations", () => ({
    useStartLocations: () => ({
        locations: reader.locations,
        nextCursor: reader.nextCursor,
        scratchFolderDescription: reader.scratchFolderDescription,
        isLoading: reader.isLoading,
        search: reader.search,
        find: (words: string) => {
            reader.search.value = words.trim();
            reader.searches.push(words.trim());
        },
        showMore: () => {
            reader.pagesAsked++;
        },
    }),
}));

const { default: ProjectPicker } = await import("./ProjectPicker.vue");

const shop = row("binding-1", "Shop");
const notes = row("binding-2", "Notes", { machine: "Work laptop" });
const offline = row("binding-3", "Archive", { isReady: false, refusal: "Its machine is offline." });

/** The picker in a host that keeps the chosen project, as the New chat dialog does. */
function picker() {
    const chosen = ref<ProjectLocationData | null>(null);
    const view = mount(
        defineComponent({
            setup: () => () =>
                h(ProjectPicker, {
                    location: chosen.value,
                    disabled: false,
                    "onUpdate:location": (value: ProjectLocationData | null) => (chosen.value = value),
                }),
        }),
        { attachTo: document.body },
    );

    return { view, chosen };
}

async function openList(view: ReturnType<typeof picker>["view"]): Promise<void> {
    await view.get("[data-project-combobox]").trigger("click");
    await flushPromises();
}

describe("the Project picker", () => {
    beforeEach(() => {
        reader.locations.value = [shop, notes, offline];
        reader.nextCursor.value = null;
        reader.isLoading.value = false;
        reader.search.value = "";
        reader.searches.length = 0;
        reader.pagesAsked = 0;
        document.body.innerHTML = "";
    });

    it("opens its list of name, machine and environment, with Offline in the same quiet text", async () => {
        const { view } = picker();
        await openList(view);

        const rows = view.findAll("[data-project-row]");
        expect(rows.map((each) => each.text())).toEqual([
            "ShopOwner laptop · Main",
            "NotesWork laptop · Main",
            "ArchiveOwner laptop · MainOffline",
        ]);
        expect(view.get("[data-project-combobox]").attributes("aria-expanded")).toBe("true");
    });

    it("offers Add a project, which leads to the Projects page", async () => {
        const { view } = picker();
        await openList(view);

        expect(view.get("[data-add-project]").attributes("href")).toBe(projectsPage().url);
    });

    it("searches from its search line", async () => {
        const { view } = picker();
        await openList(view);

        await view.get('[role="dialog"] input').setValue("note");

        expect(reader.searches.at(-1)).toBe("note");
    });

    it("chooses with Enter after moving to a row, closes and gives the focus back to the combobox", async () => {
        const { view, chosen } = picker();
        await openList(view);
        const search = view.get('[role="dialog"] input');

        // No project comes first, so two steps down reach the second project.
        await search.trigger("keydown", { key: "ArrowDown" });
        await search.trigger("keydown", { key: "ArrowDown" });
        await search.trigger("keydown", { key: "Enter" });
        await flushPromises();

        expect(chosen.value?.sourceId).toBe("binding-2");
        expect(view.find("[data-project-rows]").exists()).toBe(false);
        expect(document.activeElement).toBe(view.get("[data-project-combobox]").element);
        expect(view.get("[data-project-combobox]").text()).toContain("Notes");
        expect(view.get("[data-project-combobox]").text()).toContain("Work laptop");
    });

    it("keeps the choice when Show more reads the next page", async () => {
        reader.nextCursor.value = "page-2";
        const { view, chosen } = picker();
        await openList(view);
        await view.findAll("[data-project-row]")[0].trigger("click");
        await openList(view);

        await view.get("[data-show-more-projects]").trigger("click");
        reader.locations.value = [shop, notes, offline, row("binding-4", "Docs")];
        await flushPromises();

        expect(reader.pagesAsked).toBe(1);
        expect(chosen.value?.sourceId).toBe("binding-1");
        expect(view.findAll("[data-project-row]")).toHaveLength(4);
    });

    it("closes only its list on Escape, never the dialog around it", async () => {
        const { view } = picker();
        const closedDialog = vi.fn();
        document.body.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                closedDialog();
            }
        });
        await openList(view);

        await view.get('[role="dialog"] input').trigger("keydown", { key: "Escape" });
        await flushPromises();

        expect(view.find("[data-project-rows]").exists()).toBe(false);
        expect(closedDialog).not.toHaveBeenCalled();
    });

    it("keeps No project chosen while the first page is read, and says in its list that it loads", async () => {
        reader.locations.value = [];
        reader.isLoading.value = true;
        const { view } = picker();
        await flushPromises();

        expect(view.get("[data-project-combobox]").text()).toContain("No project");
        await openList(view);
        expect(view.get('[role="dialog"] [role="status"]').text()).toBe("Loading projects…");
    });

    it("says in one red line why a chosen project cannot run", async () => {
        const { view } = picker();
        await openList(view);

        await view.findAll("[data-project-row]")[2].trigger("click");
        await flushPromises();

        expect(view.get("[data-project-refusal]").text()).toBe("Its machine is offline.");
    });
});
