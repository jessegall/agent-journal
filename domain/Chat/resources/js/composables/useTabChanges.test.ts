// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatLayoutData, ChatTabData } from "@generated/types/chat";

type Listener = (payload: unknown) => void;
type Request = { headers: Record<string, string> };

const listeners = new Map<string, Listener>();
let onRequest: (config: Request) => Request = (config) => config;

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: Listener) => listeners.set(event, listener),
}));
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    http: {
        onRequest: (handler: typeof onRequest) => {
            onRequest = handler;

            return () => undefined;
        },
    },
}));

const { useTabChanges } = await import("./useTabChanges");

const tab = (key: string, count = 0) =>
    ({ key, count, isWaiting: false, displayStatus: "idle", agent: null }) as ChatTabData;

describe("useTabChanges", () => {
    const state = reactive({ layout: { currentKey: "open", tabs: [] } as unknown as ChatLayoutData });
    let shown: () => ChatTabData[] = () => [];

    beforeEach(() => {
        state.layout = { ...state.layout, tabs: [tab("open"), tab("beside", 1)] };

        mount(
            defineComponent(() => {
                const tabs = useTabChanges(() => state.layout);

                shown = () => tabs.value;

                return () => h("div");
            }),
        );
    });

    const count = (inboxId: string, count: number) => listeners.get(".ChatTabCountShown")?.({ inboxId, count });
    const stand = (inboxId: string, displayStatus: string) =>
        listeners.get(".ChatTabStandingShown")?.({
            inboxId,
            standing: { isWaiting: false, displayStatus, agent: null },
        });

    it("counts the messages of a chat beside the open one, and none of the open one", () => {
        count("beside", 4);
        count("open", 4);
        count("elsewhere", 4);

        expect(shown().map((shownTab) => [shownTab.key, shownTab.count])).toEqual([
            ["open", 0],
            ["beside", 4],
        ]);
    });

    it("shows what the agent does beside the count", () => {
        count("beside", 4);
        stand("beside", "working");
        stand("beside", "idle");

        expect(shown()[1]).toMatchObject({ count: 4, displayStatus: "idle" });
        stand("beside", "working");
        expect(shown()[1]).toMatchObject({ count: 4, displayStatus: "working" });
    });

    it("lets go of a change once the tabs are read again, but not of one that came during that read", async () => {
        count("beside", 4);
        onRequest({ headers: { "X-Inertia-Partial-Data": "layout" } });
        stand("beside", "working");

        state.layout = { ...state.layout, tabs: [tab("open"), tab("beside", 2)] };
        await nextTick();

        expect(shown()[1]).toMatchObject({ count: 2, displayStatus: "working" });
    });

    it("keeps a change while another value of the page is read", async () => {
        count("beside", 4);
        onRequest({ headers: { "X-Inertia-Partial-Data": "dock" } });

        state.layout = { ...state.layout, tabs: [...state.layout.tabs].reverse() };
        await nextTick();

        expect(shown().find(({ key }) => key === "beside")?.count).toBe(4);
    });
});
