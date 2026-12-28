// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";
import type { PanelItemData, PanelListData } from "@generated/types/core";

const reload = vi.hoisted(() => vi.fn());
const listeners = vi.hoisted(() => new Map<string, (payload: unknown) => void>());

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ url: "/chats/chat-1" }) }));
vi.mock("@shared/partialReloads", () => ({ reloadProps: reload }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: (payload: unknown) => void) => listeners.set(event, listener),
}));

const { useStartedAgentRows } = await import("./useStartedAgentRows");

const POSITIONS: Record<string, number> = { working: 1, waiting: 2, done: 3 };

function row(key: string, group: string, line = "Reads"): PanelItemData {
    const hasEnded = group === "done";

    return { key, line, hasEnded, group: { key: group, label: group, position: POSITIONS[group] } } as unknown as PanelItemData;
}

function listOf(...items: PanelItemData[]): PanelListData {
    return { items, keys: items.map(({ key }) => key), olderCounts: {} };
}

async function show(item: PanelItemData, inboxId = "chat-1"): Promise<void> {
    listeners.get(".StartedAgentRowShown")?.({ inboxId, item });

    await flushPromises();
}

function listShown(list: PanelListData) {
    const state = reactive({ list });
    const shown = mount(
        defineComponent({
            setup() {
                const current = useStartedAgentRows(() => state.list, "items");

                return () =>
                    h(
                        "p",
                        current.value.keys
                            .map((key) => `${key}:${current.value.items.find((i) => i.key === key)?.line}`)
                            .join(" "),
                    );
            },
        }),
    );

    return { shown, state };
}

beforeEach(() => reload.mockClear());

it("changes the one row that came along and asks nothing", async () => {
    const { shown } = listShown(listOf(row("ada", "working"), row("bob", "working")));

    await show(row("bob", "working", "Runs tests"));

    expect(shown.text()).toBe("ada:Reads bob:Runs tests");
    expect(reload).not.toHaveBeenCalled();
});

it("moves a row to the top of its new group", async () => {
    const { shown } = listShown(listOf(row("ada", "working"), row("bob", "working"), row("cid", "done")));

    await show(row("ada", "done", "Done"));

    expect(shown.text()).toBe("bob:Reads ada:Done cid:Reads");
    expect(reload).not.toHaveBeenCalled();
});

it("puts a new agent first in its group, and a group that was empty in its place", async () => {
    const { shown } = listShown(listOf(row("ada", "working"), row("cid", "done")));

    await show(row("dee", "working", "Starts"));
    expect(shown.text()).toBe("dee:Starts ada:Reads cid:Reads");

    await show(row("eva", "waiting", "Waits"));
    expect(shown.text()).toBe("dee:Starts ada:Reads eva:Waits cid:Reads");

    await show(row("ada", "done", "Done"));
    expect(shown.text()).toBe("dee:Starts eva:Waits ada:Done cid:Reads");
    expect(reload).not.toHaveBeenCalled();
});

it("reads the list anew once for an agent that is done and that it does not know", async () => {
    listShown(listOf(row("ada", "working")));

    await show(row("old", "done"));
    await show(row("old", "done", "Renamed"));

    expect(reload).toHaveBeenCalledTimes(1);
    expect(reload).toHaveBeenCalledWith({ only: ["items"] });
});

it("leaves out a row of another chat, and holds to a list that was read since", async () => {
    const { shown, state } = listShown(listOf(row("ada", "working")));

    await show(row("ada", "working", "Elsewhere"), "chat-2");
    expect(shown.text()).toBe("ada:Reads");

    await show(row("ada", "working", "Writes"));
    state.list = listOf(row("ada", "working", "Newest"));
    await flushPromises();

    expect(shown.text()).toBe("ada:Newest");
});
