// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { DashboardTableBlockData } from "@generated/types/plugins";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    router: { visit: (href: string) => visit(href) },
}));

vi.mock("../../composables/dashboardLinks", () => ({
    useDashboardLink: () => (page: string) => `/dashboard?page=${page}`,
}));

const { default: DashboardTable } = await import("./DashboardTable.vue");

function tableOf(count: number, changes: Partial<DashboardTableBlockData> = {}): DashboardTableBlockData {
    return {
        type: "table",
        title: "Files",
        isSortable: true,
        columns: [
            { key: "file", label: "File", type: "path" },
            { key: "sins", label: "Sins", type: "number" },
        ],
        entries: Array.from({ length: count }, (_, index) => ({
            file: `app/File${index}.php`,
            sins: index,
            open: `files/${index}`,
        })),
        ...changes,
    } as DashboardTableBlockData;
}

function firstCells(view: ReturnType<typeof mount>): string[] {
    return view.findAll("[data-dashboard-entry]").map((entry) => entry.find("td").text());
}

describe("DashboardTable", () => {
    beforeEach(() => visit.mockClear());

    it("shows twenty entries at a time and goes to the others with the arrows", async () => {
        const view = mount(DashboardTable, { props: { block: tableOf(45) } });

        expect(firstCells(view)).toHaveLength(20);

        const [previous, next] = view.get("[data-dashboard-table-pages]").findAll("button");

        expect(previous.attributes("disabled")).toBeDefined();

        await next.trigger("click");
        await next.trigger("click");

        expect(firstCells(view)).toHaveLength(5);
        expect(firstCells(view)[0]).toBe("app/File40.php");
    });

    it("sorts numbers from the highest first, and turns the order with a second press", async () => {
        const view = mount(DashboardTable, { props: { block: tableOf(12) } });

        await view.get('[data-dashboard-sort="sins"]').trigger("click");

        expect(firstCells(view).slice(0, 2)).toEqual(["app/File11.php", "app/File10.php"]);

        await view.get('[data-dashboard-sort="sins"]').trigger("click");

        expect(firstCells(view)[0]).toBe("app/File0.php");
    });

    it("sorts by the column chosen in the menu where there is no room for columns, and names it", async () => {
        const view = mount(DashboardTable, { props: { block: tableOf(12) }, attachTo: document.body });
        const button = view.get("[data-dashboard-sort-menu] button");

        expect(button.text()).toBe("Sort");

        await button.trigger("click");
        document.querySelector<HTMLElement>('[data-dashboard-sort-by="sins"]')?.click();
        await nextTick();

        expect(button.text()).toBe("Sins");
        expect(firstCells(view)[0]).toBe("app/File11.php");
        expect(view.get("[data-dashboard-table-lines] li").text()).toContain("app/File11.php");
        view.unmount();
    });

    it("opens the page of the entry that is pressed, and nothing for one without a page", async () => {
        const block = tableOf(2);

        block.entries[1] = { file: "app/None.php", sins: 1 };

        const view = mount(DashboardTable, { props: { block } });
        const [first, second] = view.findAll("[data-dashboard-entry]");

        await second.trigger("click");
        expect(visit).not.toHaveBeenCalled();

        await first.trigger("click");
        expect(visit).toHaveBeenCalledExactlyOnceWith("/dashboard?page=files/0");
    });

    it("says so when there are no entries", () => {
        const view = mount(DashboardTable, { props: { block: tableOf(0) } });

        expect(view.find("table").exists()).toBe(false);
        expect(view.find("[data-dashboard-no-entries]").exists()).toBe(true);
    });
});
