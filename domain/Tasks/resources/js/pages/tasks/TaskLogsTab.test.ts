// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { TaskStreamEntryData } from "@generated/types/tasks";

const logs = reactive({ status: "shown", head: [], waiting: [] as unknown[] });

vi.mock("@inertiajs/vue3", () => ({ InfiniteScroll: { template: "<div><slot /></div>" } }));
vi.mock("../../useTaskLogs", () => ({
    useTaskLogs: () => ({
        logs,
        entries: [],
        open: vi.fn(),
        revealWaiting: vi.fn(),
        retry: vi.fn(),
        failed: vi.fn(),
        refused: vi.fn(),
    }),
}));

const { default: TaskLogsTab } = await import("./TaskLogsTab.vue");

const searchedLine = { text: "Ran the release script" } as unknown as TaskStreamEntryData;

describe("a task's Logs tab", () => {
    it("hides the line a search opened once reading the logs is refused", async () => {
        const wrapper = mount(TaskLogsTab, {
            props: { logs: undefined, foundLog: { entry: searchedLine } },
            global: { stubs: { TaskLogFoundLine: { template: "<p data-found-line />" } } },
        });

        expect(wrapper.find("[data-found-line]").exists()).toBe(true);

        logs.status = "restricted";
        await wrapper.vm.$nextTick();

        expect(wrapper.find("[data-found-line]").exists()).toBe(false);
    });
});
