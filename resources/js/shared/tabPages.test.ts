import { describe, expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";

const visits: Array<{ url: string; options: Record<string, unknown> }> = [];

vi.mock("@inertiajs/vue3", () => ({
    router: {
        visit: (url: string, options: Record<string, unknown>) => visits.push({ url, options }),
    },
}));

const { useTabPages } = await import("@shared/tabPages");

const tabs = [
    { key: "general", label: "General", href: "/agents/1" },
    { key: "tasks", label: "Tasks", href: "/agents/1/tasks" },
];

describe("useTabPages", () => {
    it("starts at the rendered tab, follows a new one, and visits the address of a tab chosen", async () => {
        visits.length = 0;
        const rendered = ref("general");
        const chosen = useTabPages(() => rendered.value, () => tabs, { preserveState: true });

        expect(chosen.value).toBe("general");

        chosen.value = "tasks";
        await nextTick();

        expect(visits).toEqual([{ url: "/agents/1/tasks", options: { preserveScroll: true, preserveState: true } }]);

        rendered.value = "tasks";
        await nextTick();

        expect(chosen.value).toBe("tasks");
        expect(visits).toHaveLength(1);
    });

    it("visits nothing for a key no tab has", async () => {
        visits.length = 0;
        const chosen = useTabPages(() => "general", () => tabs);

        chosen.value = "missing";
        await nextTick();

        expect(visits).toEqual([]);
    });
});
