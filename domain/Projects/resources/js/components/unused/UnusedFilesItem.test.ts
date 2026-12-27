// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<object>()),
    usePage: () => ({ props: {}, url: "/projects/unused-files" }),
}));
vi.mock("@shared/translate", () => ({
    translate: (key: string, values: Record<string, unknown> = {}) =>
        `${key} ${Object.values(values).join(" ")}`.trim(),
}));

const { hosted } = await import("@shared/testing/pageActionHost");
const { default: UnusedFilesItem } = await import("./UnusedFilesItem.vue");

function partOf(position: number) {
    return {
        key: `part-${position}`,
        name: "Files of an agent",
        day: "20 Dec",
        size: "36 MB",
        rawName: `journal-${position}`,
        deletion: { label: `Delete part ${position}`, isDangerous: true },
    };
}

function rowOf(partCount: number) {
    const item = {
        key: "first",
        label: "Earlier install · 17 to 20 Dec",
        line: "24 folders · 1.8 GB",
        icon: "file",
        deletion: { label: "Delete all", isDangerous: true },
        parts: Array.from({ length: partCount }, (_, position) => partOf(position)),
    };

    return mount(hosted(UnusedFilesItem), { props: { item } as never });
}

it("opens an earlier install to its first folders, and to all of them when asked", async () => {
    const row = rowOf(12);

    expect(row.text()).toContain("Delete all");
    expect(row.findAll("[data-install-part]")).toHaveLength(0);

    await row.get("[aria-expanded]").trigger("click");
    expect(row.findAll("[data-install-part]")).toHaveLength(10);

    await row.get("[data-show-more]").trigger("click");
    expect(row.findAll("[data-install-part]")).toHaveLength(12);
    expect(row.find("[data-show-more]").exists()).toBe(false);
});

it("shows the name a folder has in Docker once it is pressed", async () => {
    const row = rowOf(1);

    await row.get("[aria-expanded]").trigger("click");
    expect(row.find("[data-raw-name]").exists()).toBe(false);

    await row.get("[data-install-part] [aria-expanded]").trigger("click");
    expect(row.get("[data-raw-name]").text()).toBe("journal-0");
});
