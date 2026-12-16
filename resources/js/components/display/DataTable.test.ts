// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import DataTable from "./DataTable.vue";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));

type Row = { id: string; name: string };

const items: Row[] = [
    { id: "a", name: "app" },
    { id: "b", name: "web" },
];

function mounted(withAddress: boolean) {
    return mount(DataTable, {
        props: {
            columns: [{ key: "name", label: "Name" }],
            items,
            itemKey: (item: unknown) => (item as Row).id,
            itemHref: withAddress ? (item: unknown) => `/rows/${(item as Row).id}` : undefined,
            isOpen: (item: unknown) => (item as Row).id === "b",
        },
        slots: { cell: "<span>{{ params.item.name }}</span>" },
    });
}

beforeEach(() => visit.mockReset());

it("opens a row's address on a click anywhere in it and with Enter", async () => {
    const rows = mounted(true).findAll("[data-data-table-row]");

    await rows[0].trigger("click");
    await rows[1].trigger("keydown", { key: "Enter" });

    expect(visit.mock.calls.map((call) => call[0])).toEqual(["/rows/a", "/rows/b"]);
    expect(rows[0].attributes("tabindex")).toBe("0");
    expect(rows[1].attributes("aria-current")).toBe("true");
});

it("leaves rows without an address alone", async () => {
    const row = mounted(false).get("[data-data-table-row]");

    await row.trigger("click");

    expect(visit).not.toHaveBeenCalled();
    expect(row.attributes("tabindex")).toBeUndefined();
});
