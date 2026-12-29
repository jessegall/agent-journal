// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ReadingChapterData, ReadingContentsData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: ContentsList } = await import("./ContentsList.vue");

function group(label: string, key: string, count: number): ReadingChapterData {
    return { label, pages: [], href: `/help/tools#${key}`, count, isOpen: false, mark: null };
}

const CONTENTS: ReadingContentsData = {
    chapters: [group("Agents", "agents", 5), group("Tasks", "tasks", 9)],
    sections: [],
    overview: { label: "All tools", pages: [], href: "/help/tools", count: 14, isOpen: false, mark: null },
    chaptersLabel: "Domains",
    hasNames: true,
};

function lines(counts: Record<string, number> | null): string[] {
    const view = mount(ContentsList, {
        props: { contents: CONTENTS, currentPath: "/help/tools", label: "Help", counts },
    });

    return view.findAll("[data-contents-link]").map((line) => line.text());
}

it("names the heading above the chapters that stand together", () => {
    const chapters = [{ ...group("Shelves", "shelves", 1), heading: "Library" }, group("Loans", "loans", 2)];
    const view = mount(ContentsList, {
        props: { contents: { ...CONTENTS, chapters }, currentPath: "/help/tools", label: "Help" },
    });

    expect(view.text()).toContain("Library");
});

it("counts what stands in each chapter, and only what is found while something is searched for", () => {
    expect(lines(null)).toEqual(["All tools14", "Agents5", "Tasks9"]);
    expect(lines({ "/help/tools#tasks": 2 })).toEqual(["All tools2", "Agents", "Tasks2"]);
    expect(lines({})).toEqual(["All tools", "Agents", "Tasks"]);
});
