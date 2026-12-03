// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { h } from "vue";
import type { ListPageItem } from "@/components/library/listPage";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ListPage } = await import("./ListPageLayout.vue");

type Profile = { key: string; label: string; line: string; failed?: boolean };

const items: Profile[] = [
    { key: "agent", label: "Agent", line: "Talks with you" },
    { key: "helper", label: "Helper", line: "Reads only", failed: true },
];

// The layout is generic over its items; a mounted one types them as unknown, so the test reads them back as profiles.
function rowOf(unknownItem: unknown): ListPageItem {
    const item = unknownItem as Profile;

    return {
        key: item.key,
        label: item.label,
        subline: item.line,
        href: `/profiles/${item.key}`,
        icon: "users",
        mark: item.failed ? "failed" : null,
        markLabel: item.failed ? "Failed" : undefined,
    };
}

const notices = {
    empty: { icon: "users", title: "No profiles", text: "Profiles show here." },
    start: { icon: "agents", title: "Profiles", text: "Choose one." },
} as const;

describe("ListPageLayout", () => {
    it("draws each item as a row with its icon, mark and line, and the configured actions, views and filters", async () => {
        const run = vi.fn();
        const filter = vi.fn();
        const view = mount(ListPage, {
            attachTo: document.body,
            props: {
                title: "Profiles",
                items,
                rowOf,
                selectedKey: "helper",
                listHref: "/profiles",
                actions: {
                    primary: { label: "Add profile", run, options: [{ label: "Write it yourself", href: "/profiles/new" }] },
                    menu: [{ label: "Export", href: "/profiles/export" }],
                },
                views: [{ label: "Profiles", href: "/profiles", isCurrent: true }],
                filters: [{ label: "Mine", isCurrent: false, run: filter }],
                ...notices,
            },
        });

        const rows = view.findAll("[data-list-page-row]");
        expect(rows.map((row) => row.attributes("href"))).toEqual(["/profiles/agent", "/profiles/helper"]);
        expect(rows[0]?.text()).toContain("Talks with you");
        expect(rows[1]?.get("[data-row-mark]").attributes("aria-label")).toBe("Failed");
        expect(view.find("[data-reader-start]").exists()).toBe(true);

        await view.get("[data-page-primary]").trigger("click");
        expect(run).toHaveBeenCalledOnce();
        expect(view.find("[data-page-menu]").exists()).toBe(true);
        expect(view.find("[data-page-primary-options]").exists()).toBe(true);
        expect(view.get("[data-page-views] [aria-current='page']").text()).toBe("Profiles");
        await view.get("[data-page-filters] button").trigger("click");
        expect(filter).toHaveBeenCalledOnce();
        view.unmount();
    });

    it("draws a page's own row through the item slot, and its empty state when it has no items", () => {
        const custom = mount(ListPage, {
            props: { title: "Profiles", items, rowOf, listHref: "/profiles", ...notices },
            slots: { item: ({ row }: { row: ListPageItem }) => h("p", { "data-own-row": row.key }, row.label) },
        });
        expect(custom.findAll("[data-own-row]").map((row) => row.text())).toEqual(["Agent", "Helper"]);

        const empty = mount(ListPage, {
            props: { title: "Profiles", items: [], rowOf, listHref: "/profiles", ...notices },
        });
        expect(empty.get("[data-list-page-empty]").text()).toContain("No profiles");
    });
});
